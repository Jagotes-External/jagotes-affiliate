<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Event tracking halaman biolink dan landing affiliator (page_view, link_click).
 * Menggantikan fungsi Supabase track_linktree_visit; satu baris per event,
 * dirangkum saat dibaca.
 */
class CreateLinktreeEventsTable extends Migration
{
    public function up()
    {
        Schema::create('linktree_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            // Kode referral affiliator (teks, bukan id numerik)
            $table->string('affiliator_id', 64);
            $table->string('visitor_token', 64);
            $table->boolean('is_new')->default(false);
            $table->string('event_type', 32);
            $table->text('link_url')->nullable();
            $table->date('event_date');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['affiliator_id', 'event_date', 'event_type'], 'linktree_events_aff_date_type');
            $table->index(['affiliator_id', 'visitor_token'], 'linktree_events_aff_visitor');
        });
    }

    public function down()
    {
        Schema::dropIfExists('linktree_events');
    }
}
