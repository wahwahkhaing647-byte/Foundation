<?php

return [
    'models' => [

        App\Models\User::class                           => [
            'roles'          => ['label' => 'name'],
            'media'          => ['label' => 'url'],
            'clientProfiles' => ['label' => 'id'],
            'eager_load'     => [
                'roles:id,name,guard_name',
                'roles.permissions:id,name,guard_name',
                'media:id,mediable_id,mediable_type,url',
                'clientProfiles:id,user_id,organization_id',
                'clientProfiles.organization:id,name',
            ],
        ],

        App\Models\Role::class                           => [
            'permissions' => ['label' => 'name'],
            'users'       => ['label' => 'name'],
            'eager_load'  => [
                'permissions:id,name,guard_name',
                'users:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\Permission::class                     => [
            'roles'      => ['label' => 'name'],
            'eager_load' => [
                'roles:id,name,guard_name',
            ],
        ],

        App\Models\Organization::class                   => [
            'clientProfiles' => ['label' => 'user.name'],
            'eager_load'     => [
                'clientProfiles:id,user_id,organization_id',
                'clientProfiles.user:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\ClientProfile::class                  => [
            'user'         => ['label' => 'name'],
            'organization' => ['label' => 'name'],
            'eager_load'   => [
                'user:id,first_name,middle_name,last_name,email',
                'organization:id,name',
            ],
        ],

        App\Models\Media::class                          => [
            'mediable'   => ['label' => 'id'],
            'eager_load' => ['mediable'],
        ],

        App\Models\Message::class                        => [
            'eager_load' => [],
        ],

        App\Models\CommonTable::class                    => [
            'eager_load' => [],
        ],

        App\Models\MasterDataCategory::class             => [
            'items'      => ['label' => 'value'],
            'eager_load' => [
                'items:id,master_data_category_id,key,value,label,is_active,sort_order',
            ],
        ],

        App\Models\MasterDataItem::class                 => [
            'category'   => ['label' => 'name'],
            'eager_load' => [
                'category:id,key,name',
            ],
        ],

        App\Models\Category::class                       => [
            'creator'    => ['label' => 'name'],
            'status'     => [
                'label'        => 'value',
                'category_key' => 'category-status',
            ],
            'eager_load' => [
                'creator:id,first_name,middle_name,last_name,email',
                'status:id,key,value,label',
                'media:id,mediable_id,mediable_type,url,original_filename,mime_type',
            ],
        ],

        App\Models\Project::class                        => [
            'category'   => ['label' => 'name'],
            'status'     => [
                'label'        => 'value',
                'category_key' => 'project-status',
            ],

            'creator'    => ['label' => 'name'],
            'eager_load' => [
                'category:id,name',
                'status:id,key,value,label',
                'creator:id,first_name,middle_name,last_name,email',
                'media:id,mediable_id,mediable_type,url,original_filename,mime_type',
            ],
        ],
        App\Models\FinancialAssistanceApplication::class => [
            'project'    => ['label' => 'name'],
            'user'       => ['label' => 'name'],
            'status'     => [
                'label'        => 'value',
                'category_key' => 'status',
            ],
            'reviewer'   => ['label' => 'name'],
            'media'      => ['label' => 'original_filename'],

            'eager_load' => [
                'project:id,name,project_code',
                'user:id,first_name,middle_name,last_name,email',
                'status:id,master_data_category_id,key,value,label',
                'reviewer:id,first_name,middle_name,last_name,email',
                'media',
            ],
        ],

        App\Models\Donation::class => [
            'user' => ['label' => 'name'],
            'project' => ['label' => 'name'],
            'status' => ['label' => 'value', 'category_key' => 'payment-status'],
            'eager_load' => [
                'user:id,first_name,middle_name,last_name,email',
                'project:id,name,project_code',
                'status:id,master_data_category_id,key,value,label',
                'latestPayment.status',
                'payments.status',
                'payments.media',
                'payments.verifier:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\OperatingExpense::class => [
            'category' => ['label' => 'label'],
            'status' => ['label' => 'label', 'category_key' => 'operating-expense-status'],
            'creator' => ['label' => 'name'],
            'submitter' => ['label' => 'name'],
            'reviewer' => ['label' => 'name'],
            'media' => ['label' => 'original_filename'],
            'eager_load' => [
                'category:id,master_data_category_id,key,value,label',
                'status:id,master_data_category_id,key,value,label',
                'creator:id,first_name,middle_name,last_name,email',
                'submitter:id,first_name,middle_name,last_name,email',
                'reviewer:id,first_name,middle_name,last_name,email',
                'reviews.reviewer:id,first_name,middle_name,last_name,email',
                'payment.recorder:id,first_name,middle_name,last_name,email',
                'payment.media',
                'media',
            ],
        ],

        App\Models\OperatingExpensePayment::class => [
            'expense' => ['label' => 'title'],
            'recorder' => ['label' => 'name'],
            'media' => ['label' => 'original_filename'],
            'eager_load' => [
                'expense:id,expense_code,status_id,title',
                'expense.status:id,master_data_category_id,key,value,label',
                'recorder:id,first_name,middle_name,last_name,email',
                'media',
            ],
        ],

        App\Models\OperatingExpenseReview::class => [
            'expense' => ['label' => 'title'],
            'reviewer' => ['label' => 'name'],
            'eager_load' => [
                'expense:id,expense_code,title',
                'reviewer:id,first_name,middle_name,last_name,email',
            ],
        ],

        App\Models\RoleRequestApplication::class         => [
            'user'          => ['label' => 'name'],

            'requestedRole' => ['label' => 'name'],

            'status'        => [
                'label'        => 'value',
                'category_key' => 'status',
            ],

            'reviewer'      => ['label' => 'name'],

            'detail'        => ['label' => 'id'],

            'media'         => ['label' => 'original_filename'],

            'eager_load'    => [
                'user:id,first_name,middle_name,last_name,email',
                'requestedRole:id,name,guard_name',
                'status:id,master_data_category_id,key,value,label,is_active',
                'status.category:id,key,name',
                'reviewer:id,first_name,middle_name,last_name,email',
                'detail',
                'media',
            ],
        ],

    ],
    'contexts' => [
        App\Models\FinancialAssistanceApplication::class => [
            'disbursement_index' => [
                'project:id,name,project_code',
                'user:id,first_name,middle_name,last_name,email',
                'status:id,master_data_category_id,key,value,label',
                'disbursement:id,financial_assistance_application_id,payment_method,payment_provider,disbursed_at',
            ],
            'disbursement_detail' => [
                'project:id,name,project_code',
                'user:id,first_name,middle_name,last_name,email',
                'status:id,master_data_category_id,key,value,label',
                'reviewer:id,first_name,middle_name,last_name,email',
                'disbursement',
                'disbursement.disburser:id,first_name,middle_name,last_name,email',
            ],
        ],
    ],
];
