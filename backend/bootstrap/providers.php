<?php

use App\Providers\AppServiceProvider;
use App\Modules\Identity\Infrastructure\IdentityServiceProvider;
use App\Modules\Organization\Infrastructure\OrganizationServiceProvider;
use App\Modules\Authorization\Infrastructure\AuthorizationServiceProvider;
use App\Modules\Users\Infrastructure\UsersServiceProvider;
use App\Modules\Audit\Infrastructure\AuditServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    OrganizationServiceProvider::class,
    AuthorizationServiceProvider::class,
    UsersServiceProvider::class,
    AuditServiceProvider::class,
    \App\Modules\Catalog\Infrastructure\CatalogServiceProvider::class,
    \App\Modules\Customers\Infrastructure\CustomersServiceProvider::class,
    \App\Modules\Suppliers\Infrastructure\SuppliersServiceProvider::class,
    \App\Modules\Inventory\Infrastructure\InventoryServiceProvider::class,
    \App\Modules\Purchasing\Infrastructure\PurchasingServiceProvider::class,
    \App\Modules\Sales\Infrastructure\SalesServiceProvider::class,
    \App\Modules\CashManagement\Infrastructure\CashManagementServiceProvider::class,
    \App\Modules\Production\Infrastructure\ProductionServiceProvider::class,
    \App\Modules\CustomerRelationship\Infrastructure\CustomerRelationshipServiceProvider::class,
    \App\Modules\Reports\Infrastructure\ReportsServiceProvider::class,
    \App\Modules\Workflow\Infrastructure\WorkflowServiceProvider::class,
    \App\Modules\AiAssistant\Infrastructure\AiAssistantServiceProvider::class,
    \App\Modules\Finance\Infrastructure\FinanceServiceProvider::class,
];
