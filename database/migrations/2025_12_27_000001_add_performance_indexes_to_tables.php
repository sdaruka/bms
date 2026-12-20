<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add indexes to orders table for better query performance
        Schema::table('orders', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('orders'))->pluck('name')->toArray();

            if (!in_array('orders_status_index', $indexes)) {
                $table->index('status', 'orders_status_index');
            }
            if (!in_array('orders_delivery_date_index', $indexes)) {
                $table->index('delivery_date', 'orders_delivery_date_index');
            }
            if (!in_array('orders_user_status_index', $indexes)) {
                $table->index(['user_id', 'status'], 'orders_user_status_index');
            }
            if (!in_array('orders_assignedto_index', $indexes)) {
                $table->index('assignedto', 'orders_assignedto_index');
            }
            if (!in_array('orders_created_at_index', $indexes)) {
                $table->index('created_at', 'orders_created_at_index');
            }
        });

        // Add indexes to notifications table
        Schema::table('notifications', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('notifications'))->pluck('name')->toArray();

            if (!in_array('notifications_user_read_index', $indexes)) {
                $table->index(['user_id', 'is_read'], 'notifications_user_read_index');
            }
            if (!in_array('notifications_created_at_index', $indexes)) {
                $table->index('created_at', 'notifications_created_at_index');
            }
            if (!in_array('notifications_order_id_index', $indexes)) {
                $table->index('order_id', 'notifications_order_id_index');
            }
        });

        // Add indexes to order_items table
        Schema::table('order_items', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('order_items'))->pluck('name')->toArray();

            if (!in_array('order_items_order_id_index', $indexes)) {
                $table->index('order_id', 'order_items_order_id_index');
            }
            if (!in_array('order_items_product_id_index', $indexes)) {
                $table->index('product_id', 'order_items_product_id_index');
            }
            if (!in_array('order_items_is_delivered_index', $indexes)) {
                $table->index('is_delivered', 'order_items_is_delivered_index');
            }
        });

        // Add indexes to users table
        Schema::table('users', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('users'))->pluck('name')->toArray();

            if (!in_array('users_role_index', $indexes)) {
                $table->index('role', 'users_role_index');
            }
            if (!in_array('users_is_active_index', $indexes)) {
                $table->index('is_active', 'users_is_active_index');
            }
            if (!in_array('users_email_index', $indexes)) {
                $table->index('email', 'users_email_index');
            }
        });

        // Add indexes to products table
        Schema::table('products', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('products'))->pluck('name')->toArray();

            if (!in_array('products_name_index', $indexes)) {
                $table->index('name', 'products_name_index');
            }
        });

        // Add indexes to transactions table (if exists)
        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                $indexes = collect(Schema::getIndexes('transactions'))->pluck('name')->toArray();

                if (!in_array('transactions_account_id_index', $indexes)) {
                    $table->index('account_id', 'transactions_account_id_index');
                }
                if (!in_array('transactions_date_index', $indexes)) {
                    $table->index('date', 'transactions_date_index');
                }
                if (!in_array('transactions_type_index', $indexes)) {
                    $table->index('type', 'transactions_type_index');
                }
                if (!in_array('transactions_user_id_index', $indexes)) {
                    $table->index('user_id', 'transactions_user_id_index');
                }
                if (!in_array('transactions_customer_id_index', $indexes)) {
                    $table->index('customer_id', 'transactions_customer_id_index');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('orders'))->pluck('name')->toArray();

            if (in_array('orders_status_index', $indexes)) {
                $table->dropIndex('orders_status_index');
            }
            if (in_array('orders_delivery_date_index', $indexes)) {
                $table->dropIndex('orders_delivery_date_index');
            }
            if (in_array('orders_user_status_index', $indexes)) {
                $table->dropIndex('orders_user_status_index');
            }
            if (in_array('orders_assignedto_index', $indexes)) {
                $table->dropIndex('orders_assignedto_index');
            }
            if (in_array('orders_created_at_index', $indexes)) {
                $table->dropIndex('orders_created_at_index');
            }
        });

        Schema::table('notifications', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('notifications'))->pluck('name')->toArray();

            if (in_array('notifications_user_read_index', $indexes)) {
                $table->dropIndex('notifications_user_read_index');
            }
            if (in_array('notifications_created_at_index', $indexes)) {
                $table->dropIndex('notifications_created_at_index');
            }
            if (in_array('notifications_order_id_index', $indexes)) {
                $table->dropIndex('notifications_order_id_index');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('order_items'))->pluck('name')->toArray();

            if (in_array('order_items_order_id_index', $indexes)) {
                $table->dropIndex('order_items_order_id_index');
            }
            if (in_array('order_items_product_id_index', $indexes)) {
                $table->dropIndex('order_items_product_id_index');
            }
            if (in_array('order_items_is_delivered_index', $indexes)) {
                $table->dropIndex('order_items_is_delivered_index');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('users'))->pluck('name')->toArray();

            if (in_array('users_role_index', $indexes)) {
                $table->dropIndex('users_role_index');
            }
            if (in_array('users_is_active_index', $indexes)) {
                $table->dropIndex('users_is_active_index');
            }
            if (in_array('users_email_index', $indexes)) {
                $table->dropIndex('users_email_index');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $indexes = collect(Schema::getIndexes('products'))->pluck('name')->toArray();

            if (in_array('products_name_index', $indexes)) {
                $table->dropIndex('products_name_index');
            }
        });

        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                $indexes = collect(Schema::getIndexes('transactions'))->pluck('name')->toArray();

                if (in_array('transactions_account_id_index', $indexes)) {
                    $table->dropIndex('transactions_account_id_index');
                }
                if (in_array('transactions_date_index', $indexes)) {
                    $table->dropIndex('transactions_date_index');
                }
                if (in_array('transactions_type_index', $indexes)) {
                    $table->dropIndex('transactions_type_index');
                }
                if (in_array('transactions_user_id_index', $indexes)) {
                    $table->dropIndex('transactions_user_id_index');
                }
                if (in_array('transactions_customer_id_index', $indexes)) {
                    $table->dropIndex('transactions_customer_id_index');
                }
            });
        }
    }
};
