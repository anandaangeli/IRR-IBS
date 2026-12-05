<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_permits', function (Blueprint $t) {
            $t->id();
            $t->string('permit_id', 50)->unique();
            $t->string('permit_desc');
            $t->string('product_code', 10);
            $t->unsignedTinyInteger('type_workflow')->default(1); // 1 sambung, 2 ulang dari awal
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('master_sites', function (Blueprint $t) {
            $t->id();
            $t->string('site_id', 50)->unique();
            $t->string('site_name');
            $t->string('region', 100)->nullable();
            $t->text('address')->nullable();
            $t->string('building_type', 100)->nullable();
            $t->timestamps();
        });

        Schema::create('approval_configs', function (Blueprint $t) {
            $t->id();
            $t->string('permit_id', 50);
            $t->string('type', 50); // CHECKER1, CHECKER2, APPROVAL, CC
            $t->unsignedInteger('lvl_approval')->default(1);
            $t->string('nik', 50);
            $t->string('email_approval');
            $t->date('valid_fr')->nullable();
            $t->date('valid_to')->nullable();
            $t->timestamps();
            $t->index(['permit_id', 'type', 'lvl_approval']);
        });

        Schema::create('irr_documents', function (Blueprint $t) {
            $t->id();
            $t->string('document_no', 100)->unique();
            $t->string('permit_id', 50);
            $t->string('site_id', 50);
            $t->unsignedTinyInteger('month');
            $t->unsignedSmallInteger('year');
            $t->unsignedInteger('sequence_no');
            $t->string('status', 50)->default('DRAFT');
            $t->unsignedInteger('current_approval_level')->default(0);
            $t->string('rejected_from_stage', 50)->nullable();
            $t->json('technical_info')->nullable();
            $t->json('financial_info')->nullable();
            $t->text('footnote')->nullable();
            $t->string('initialed_document_path')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('updated_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['permit_id', 'year', 'sequence_no']); // nomor urut reset per tahun per produk
            $t->index(['status', 'site_id']);
        });

        Schema::create('irr_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('irr_document_id')->constrained()->cascadeOnDelete();
            $t->string('file_type', 50); // CUSTOMER_REVENUE, LAYOUT_BUILDING, ANTENNA_POLE, PNL_HISTORY, INITIALED_PARAF, OTHER
            $t->string('original_name');
            $t->string('file_path');
            $t->unsignedBigInteger('file_size');
            $t->string('mime_type', 100);
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('irr_approval_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('irr_document_id')->constrained()->cascadeOnDelete();
            $t->string('stage', 50); // VERIF_1, VERIF_2, APPROVAL_LVL_n
            $t->foreignId('user_id')->constrained();
            $t->string('action', 50); // SUBMIT, APPROVE, REJECT, RESUBMIT
            $t->text('reason')->nullable();
            $t->timestamp('acted_at')->useCurrent();
        });

        Schema::create('irr_activity_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('irr_document_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_nik', 50)->nullable();
            $t->string('user_name')->nullable();
            $t->string('event_type', 100);
            $t->text('description');
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['irr_activity_logs', 'irr_approval_histories', 'irr_attachments', 'irr_documents', 'approval_configs', 'master_sites', 'master_permits'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
