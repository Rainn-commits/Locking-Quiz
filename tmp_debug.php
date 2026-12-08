<?php
// debug
$q = \App\Models\Quiz::factory()->create();
$u = \App\Models\User::factory()->create();
\Laravel\Sanctum\Sanctum::actingAs($u);
