<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('publications')) {
            return;
        }

        Schema::table('publications', function (Blueprint $table): void {
            if (! Schema::hasColumn('publications', 'data_source_date')) {
                $table->date('data_source_date')->nullable()->after('publication_date');
            }
            if (! Schema::hasColumn('publications', 'last_reviewed_at')) {
                $table->timestamp('last_reviewed_at')->nullable()->after('published_at');
            }
            if (! Schema::hasColumn('publications', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('updated_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('publications', 'safety_review_status')) {
                $table->string('safety_review_status', 40)->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('publications', 'safety_review_notes')) {
                $table->text('safety_review_notes')->nullable()->after('safety_review_status');
            }
            if (! Schema::hasColumn('publications', 'safety_reviewed_at')) {
                $table->timestamp('safety_reviewed_at')->nullable()->after('safety_review_notes');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('publications')) {
            return;
        }

        Schema::table('publications', function (Blueprint $table): void {
            foreach (['safety_reviewed_at', 'safety_review_notes', 'safety_review_status', 'reviewed_by', 'last_reviewed_at', 'data_source_date'] as $column) {
                if (Schema::hasColumn('publications', $column)) {
                    if ($column === 'reviewed_by') {
                        $table->dropConstrainedForeignId('reviewed_by');
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });
    }
};
