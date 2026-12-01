<?php

namespace App\Enums;

enum Permission: string
{
    case ManageUsers = 'users.manage';
    case ManageSettings = 'settings.manage';
    case ManageCatalog = 'catalog.manage';
    case DeleteRecords = 'records.delete';
    case OpenBox = 'inventory.open_box';
    case AdjustStock = 'inventory.adjust';
    case ManagePurchasing = 'purchasing.manage';
    case ManagePayables = 'payables.manage';
    case ManageKhata = 'khata.manage';
    case SubmitCash = 'cash.submit';
    case FinalizeCash = 'cash.finalize';
    case RecordHomeItems = 'home.record_items';
    case WithdrawHomeCash = 'home.withdraw_cash';
    case ViewFinancialReports = 'reports.financial';
    case ViewStockReports = 'reports.stock';
}
