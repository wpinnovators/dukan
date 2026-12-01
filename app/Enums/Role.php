<?php

namespace App\Enums;

enum Role: string
{
    case Administrator = 'administrator';
    case Salesman = 'salesman';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::Salesman => 'Salesman',
        };
    }

    /**
     * Permissions granted to this role.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Administrator => Permission::cases(),
            self::Salesman => [
                Permission::ManageCatalog,
                Permission::OpenBox,
                Permission::ManagePurchasing,
                Permission::ManageKhata,
                Permission::SubmitCash,
                Permission::RecordHomeItems,
                Permission::ViewStockReports,
            ],
        };
    }
}
