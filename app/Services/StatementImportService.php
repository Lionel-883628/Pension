<?php

namespace App\Services;

use App\Models\AssetManager;
use App\Models\FundPortfolioStatement;
use App\Models\PensionFund;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class StatementImportService
{
    protected PerformanceCalculationService $calculator;

    public function __construct(PerformanceCalculationService $calculator)
    {
        $this->calculator = $calculator;
    }

    /**
     * Parse and store a statement from an uploaded file.
     * Returns the created/updated FundPortfolioStatement.
     */
    public function import(
        UploadedFile $file,
        int $pensionFundId,
        int $assetManagerId,
        int $periodMonth,
        int $periodYear,
        int $uploadedById
    ): FundPortfolioStatement {
        $extension = strtolower($file->getClientOriginalExtension());
        $fileType  = $this->resolveFileType($extension);

        // Store the file
        $storedPath = $file->store('performance_statements/' . $periodYear, 'local');

        // Parse data from the file
        $data = match ($fileType) {
            'excel' => $this->parseExcel($file),
            'csv'   => $this->parseCsv($file),
            'pdf'   => $this->parsePdf($file),
            default => [],
        };

        // Merge with any manually entered data (data may be empty if parse fails, user fills manually)
        $statementDate = $data['statement_date'] ?? now()->setYear($periodYear)->setMonth($periodMonth)->endOfMonth()->toDateString();
        $receivedDate  = $data['received_date'] ?? now()->toDateString();

        $statement = FundPortfolioStatement::updateOrCreate(
            [
                'pension_fund_id'  => $pensionFundId,
                'asset_manager_id' => $assetManagerId,
                'period_month'     => $periodMonth,
                'period_year'      => $periodYear,
            ],
            [
                'statement_date'        => $statementDate,
                'received_date'         => $receivedDate,
                'opening_fund_value'    => $data['opening_fund_value'] ?? 0,
                'closing_fund_value'    => $data['closing_fund_value'] ?? 0,
                'contributions_received'=> $data['contributions_received'] ?? 0,
                'withdrawals_paid'      => $data['withdrawals_paid'] ?? 0,
                'investment_income'     => $data['investment_income'] ?? 0,
                'management_fees'       => $data['management_fees'] ?? 0,
                'net_asset_value'       => $data['net_asset_value'] ?? $data['closing_fund_value'] ?? 0,
                'equities_value'        => $data['equities_value'] ?? 0,
                'bonds_value'           => $data['bonds_value'] ?? 0,
                'property_value'        => $data['property_value'] ?? 0,
                'cash_value'            => $data['cash_value'] ?? 0,
                'money_market_value'    => $data['money_market_value'] ?? 0,
                'alternatives_value'    => $data['alternatives_value'] ?? 0,
                'offshore_value'        => $data['offshore_value'] ?? 0,
                'other_assets_value'    => $data['other_assets_value'] ?? 0,
                'gross_return'          => $data['gross_return'] ?? null,
                'net_return'            => $data['net_return'] ?? null,
                'benchmark_return'      => $data['benchmark_return'] ?? null,
                'source_file_name'      => $file->getClientOriginalName(),
                'source_file_type'      => $fileType,
                'source_file_path'      => $storedPath,
                'status'                => 'draft',
                'uploaded_by'           => $uploadedById,
            ]
        );

        // Auto-calculate performance metrics
        try {
            $this->calculator->calculate($statement);
        } catch (\Throwable $e) {
            Log::warning('Performance calculation failed after import: ' . $e->getMessage());
        }

        return $statement;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Parsers
    // ─────────────────────────────────────────────────────────────────────────

    protected function parseExcel(UploadedFile $file): array
    {
        try {
            $rows = Excel::toArray(new \App\Imports\StatementSheetImport(), $file);
            if (empty($rows[0])) {
                return [];
            }
            return $this->normalizeRows($rows[0]);
        } catch (\Throwable $e) {
            Log::warning('Excel parse failed: ' . $e->getMessage());
            return [];
        }
    }

    protected function parseCsv(UploadedFile $file): array
    {
        try {
            $rows = Excel::toArray(new \App\Imports\StatementSheetImport(), $file, null, \Maatwebsite\Excel\Excel::CSV);
            if (empty($rows[0])) {
                return [];
            }
            return $this->normalizeRows($rows[0]);
        } catch (\Throwable $e) {
            Log::warning('CSV parse failed: ' . $e->getMessage());
            return [];
        }
    }

    protected function parsePdf(UploadedFile $file): array
    {
        // PDF parsing — extract text and apply keyword matching
        try {
            $parser  = new \Smalot\PdfParser\Parser();
            $pdf     = $parser->parseFile($file->getPathname());
            $text    = $pdf->getText();

            return $this->extractFromText($text);
        } catch (\Throwable $e) {
            // smalot/pdfparser may not be installed; fall through gracefully
            Log::warning('PDF parse failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Normalise a 2D array of rows (first row = headers) into a keyed data map.
     */
    protected function normalizeRows(array $rows): array
    {
        if (count($rows) < 2) {
            return [];
        }

        // First row is headers, rest is data (take first data row or sum all numeric rows)
        $headers = array_map(fn ($h) => Str::slug((string) $h, '_'), $rows[0]);

        // Build a key => value map from all rows (last value wins per key)
        $data = [];
        foreach (array_slice($rows, 1) as $row) {
            $row = array_values($row);
            foreach ($headers as $i => $header) {
                $val = $row[$i] ?? null;
                if ($val !== null && $val !== '') {
                    $data[$header] = $this->sanitizeNumber($val);
                }
            }
        }

        return $this->mapFields($data);
    }

    /**
     * Map flexible header names to our canonical field names.
     */
    protected function mapFields(array $data): array
    {
        $fieldMap = [
            // Opening value aliases
            'opening_fund_value'     => ['opening_fund_value', 'opening_value', 'opening_nav', 'fund_value_open', 'open_value', 'beginning_value', 'bov'],
            // Closing value aliases
            'closing_fund_value'     => ['closing_fund_value', 'closing_value', 'closing_nav', 'fund_value_close', 'close_value', 'ending_value', 'eov'],
            // NAV
            'net_asset_value'        => ['net_asset_value', 'nav', 'total_nav', 'total_fund_value', 'fund_nav'],
            // Contributions
            'contributions_received' => ['contributions_received', 'contributions', 'inflows', 'deposits', 'total_contributions'],
            // Withdrawals
            'withdrawals_paid'       => ['withdrawals_paid', 'withdrawals', 'outflows', 'benefits_paid', 'total_withdrawals'],
            // Investment income
            'investment_income'      => ['investment_income', 'income', 'interest_earned', 'dividends', 'total_income'],
            // Fees
            'management_fees'        => ['management_fees', 'fees', 'admin_fees', 'total_fees', 'fee'],
            // Asset classes
            'equities_value'         => ['equities_value', 'equities', 'shares', 'stocks', 'listed_equities'],
            'bonds_value'            => ['bonds_value', 'bonds', 'fixed_income', 'fixed_interest', 'government_bonds'],
            'property_value'         => ['property_value', 'property', 'real_estate', 'immovable_property'],
            'cash_value'             => ['cash_value', 'cash', 'cash_equivalents', 'bank'],
            'money_market_value'     => ['money_market_value', 'money_market', 'mm', 'treasury_bills'],
            'alternatives_value'     => ['alternatives_value', 'alternatives', 'alts', 'hedge_funds', 'private_equity'],
            'offshore_value'         => ['offshore_value', 'offshore', 'foreign', 'international'],
            'other_assets_value'     => ['other_assets_value', 'other_assets', 'other', 'others'],
            // Returns
            'gross_return'           => ['gross_return', 'gross_return_percent', 'gross_performance', 'return_gross'],
            'net_return'             => ['net_return', 'net_return_percent', 'net_performance', 'return_net', 'performance'],
            'benchmark_return'       => ['benchmark_return', 'benchmark', 'benchmark_percent', 'index_return'],
        ];

        $resolved = [];
        foreach ($fieldMap as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                if (array_key_exists($alias, $data)) {
                    $resolved[$canonical] = $data[$alias];
                    break;
                }
            }
        }

        return $resolved;
    }

    /**
     * Extract values from raw PDF text using keyword patterns.
     */
    protected function extractFromText(string $text): array
    {
        $data = [];
        $text = preg_replace('/\s+/', ' ', $text);

        $patterns = [
            'opening_fund_value'     => '/(?:opening|beginning)\s+(?:fund\s+)?(?:value|balance|nav)[:\s]+([0-9,\.]+)/i',
            'closing_fund_value'     => '/(?:closing|ending)\s+(?:fund\s+)?(?:value|balance|nav)[:\s]+([0-9,\.]+)/i',
            'net_asset_value'        => '/(?:net\s+asset\s+value|nav|total\s+fund)[:\s]+([0-9,\.]+)/i',
            'contributions_received' => '/(?:contributions?\s+received|inflows?)[:\s]+([0-9,\.]+)/i',
            'withdrawals_paid'       => '/(?:withdrawals?\s+paid|benefits?\s+paid|outflows?)[:\s]+([0-9,\.]+)/i',
            'investment_income'      => '/(?:investment\s+income|income|dividends?)[:\s]+([0-9,\.]+)/i',
            'management_fees'        => '/(?:management\s+fees?|admin\s+fees?|fees?)[:\s]+([0-9,\.]+)/i',
            'equities_value'         => '/(?:equities|shares|stocks?)[:\s]+([0-9,\.]+)/i',
            'bonds_value'            => '/(?:bonds?|fixed[\s\-]income)[:\s]+([0-9,\.]+)/i',
            'property_value'         => '/(?:property|real\s+estate)[:\s]+([0-9,\.]+)/i',
            'cash_value'             => '/(?:cash(?:\s+and\s+equivalents)?)[:\s]+([0-9,\.]+)/i',
            'money_market_value'     => '/(?:money\s+market|treasury\s+bills?)[:\s]+([0-9,\.]+)/i',
            'gross_return'           => '/(?:gross\s+return|gross\s+performance)[:\s]+([0-9\.\-]+)\s*%/i',
            'net_return'             => '/(?:net\s+return|net\s+performance|performance)[:\s]+([0-9\.\-]+)\s*%/i',
            'benchmark_return'       => '/(?:benchmark|index\s+return)[:\s]+([0-9\.\-]+)\s*%/i',
        ];

        foreach ($patterns as $field => $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $data[$field] = $this->sanitizeNumber($m[1]);
            }
        }

        return $data;
    }

    protected function sanitizeNumber(mixed $value): float|string
    {
        if (is_string($value)) {
            // Remove currency symbols, commas, spaces
            $cleaned = str_replace(['$', ',', ' ', 'USD', 'ZWL', 'ZIG'], '', $value);
            return is_numeric($cleaned) ? (float) $cleaned : $value;
        }
        return is_numeric($value) ? (float) $value : $value;
    }

    protected function resolveFileType(string $extension): string
    {
        return match ($extension) {
            'xlsx', 'xls', 'xlsm', 'ods' => 'excel',
            'csv'                          => 'csv',
            'pdf'                          => 'pdf',
            default                        => 'unknown',
        };
    }
}
