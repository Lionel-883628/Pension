<?php

namespace App\Imports;

use App\Models\Member;
use App\Models\PensionFund;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;

class MembersImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnError
{
    use SkipsErrors;

    protected int $customerId;
    protected int $pensionFundId;

    public function __construct(int $customerId, int $pensionFundId)
    {
        $this->customerId = $customerId;
        $this->pensionFundId = $pensionFundId;
    }

    public function model(array $row): ?Member
    {
        // Parse dates - handle various formats
        $dob = $this->parseDate($row['dob'] ?? $row['date_of_birth'] ?? null);
        $dateJoinedCompany = $this->parseDate($row['date_joined_company'] ?? $row['date-joined-company'] ?? null);
        $dateJoinedFund = $this->parseDate($row['date_joined_fund'] ?? $row['date-joined-fund'] ?? null);

        // Skip if member above 65
        if ($dob && $dob->age > 65) {
            return null;
        }

        return new Member([
            'customer_id' => $this->customerId,
            'pension_fund_id' => $this->pensionFundId,
            'name' => $row['name'] ?? '',
            'surname' => $row['surname'] ?? '',
            'dob' => $dob,
            'gender' => $row['gender'] ?? 'Male',
            'id_number' => $row['id_number'] ?? $row['id-number'] ?? '',
            'date_joined_company' => $dateJoinedCompany,
            'date_joined_fund' => $dateJoinedFund,
            'address' => $row['address'] ?? '',
            'phone_number' => $row['phone_number'] ?? $row['phone-number'] ?? '',
            'salary' => $row['salary'] ?? 0,
            'status' => 'pending',
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'surname' => 'required|string',
            'id_number' => ['required', 'regex:/^\d{2}-\d{5,7}[A-Z]\d{2}$/'],
        ];
    }

    protected function parseDate($value): ?Carbon
    {
        if (empty($value)) return null;

        try {
            // Try dd/mm/yyyy first
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $value)) {
                return Carbon::createFromFormat('d/m/Y', $value);
            }
            return Carbon::parse($value);
        } catch (\Exception $e) {
            return null;
        }
    }
}
