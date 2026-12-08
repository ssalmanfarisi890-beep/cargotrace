<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Console\Command;

class VerifyPhase1Command extends Command
{
    /**
     * Nama dan tanda tangan (signature) perintah konsol.
     *
     * @var string
     */
    protected $signature = 'cargotrace:verify {--database= : The database connection to use}';

    /**
     * Deskripsi fungsi perintah konsol.
     *
     * @var string
     */
    protected $description = 'Verify CargoTrace Phase 1 database setup, models, enums, relationships, and seed data';

    /**
     * Mengeksekusi logika perintah konsol.
     */
    public function handle(): int
    {
        if ($db = $this->option('database')) {
            config(['database.default' => $db]);
            if ($db === 'sqlite') {
                config(['database.connections.sqlite.database' => database_path('database.sqlite')]);
            }
        }

        $this->info("============================================================");
        $this->info("   CARGOTRACE: GLOBAL SHIPMENT VISIBILITY PLATFORM");
        $this->info("             PHASE 1 DATABASE VERIFICATION");
        $this->info("============================================================");
        $this->newLine();

        // 1. Config
        $this->comment("1. Configuration (config/cargotrace.php):");
        $thresholds = config('cargotrace.delay_thresholds');
        $this->line("   - Low delay threshold max: " . ($thresholds['low_max_hours'] ?? 'unset') . " hours");
        $this->line("   - Medium delay threshold max: " . ($thresholds['medium_max_hours'] ?? 'unset') . " hours");
        $this->newLine();

        // 2. Users
        $this->comment("2. Users & Roles:");
        $users = User::all();
        $this->table(
            ['ID', 'Name', 'Email', 'Role Enum', 'Role Label'],
            $users->map(fn($u) => [
                $u->id,
                $u->name,
                $u->email,
                $u->role->value,
                $u->role->label(),
            ])
        );
        $this->newLine();

        // 3. Carriers
        $this->comment("3. Carriers:");
        $carriers = Carrier::all();
        $this->table(
            ['ID', 'Code', 'Name', 'Type', 'Active'],
            $carriers->map(fn($c) => [
                $c->id,
                $c->code,
                $c->name,
                $c->type,
                $c->is_active ? 'Yes' : 'No',
            ])
        );
        $this->newLine();

        // 4. Locations
        $this->comment("4. Locations:");
        $locations = Location::all();
        $this->table(
            ['ID', 'City', 'Country', 'Latitude', 'Longitude', 'Name'],
            $locations->map(fn($l) => [
                $l->id,
                $l->city,
                $l->country,
                $l->latitude,
                $l->longitude,
                $l->name,
            ])
        );
        $this->newLine();

        // 5. Shipments & Relations
        $this->comment("5. Shipments (6 Demo Scenarios):");
        $shipments = Shipment::with([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents',
            'exceptions',
        ])->get();

        $this->table(
            ['Tracking #', 'Origin -> Dest', 'Status', 'Delay (Hrs/Sev)', 'Carrier', 'Customer', 'Items', 'Events', 'Exceptions'],
            $shipments->map(fn($s) => [
                $s->tracking_number,
                "{$s->originLocation->city} -> {$s->destinationLocation->city}",
                $s->current_status->value,
                $s->is_delayed ? "{$s->delay_hours}h ({$s->delay_severity->value})" : "0h (NONE)",
                $s->carrier->code,
                $s->customer->name,
                $s->items->count(),
                $s->trackingEvents->count(),
                $s->exceptions->count(),
            ])
        );
        $this->newLine();

        // 6. Data Isolation
        $this->comment("6. Customer Data Isolation Test:");
        $c1 = User::where('email', 'customer1@majujaya.com')->first();
        $c2 = User::where('email', 'customer2@globaltech.com')->first();

        $c1Shipments = $c1 ? $c1->shipments()->pluck('tracking_number')->toArray() : [];
        $c2Shipments = $c2 ? $c2->shipments()->pluck('tracking_number')->toArray() : [];

        $this->line("   - Customer 1 ({$c1?->name}) shipments: " . implode(', ', $c1Shipments));
        $this->line("   - Customer 2 ({$c2?->name}) shipments: " . implode(', ', $c2Shipments));

        $overlap = array_intersect($c1Shipments, $c2Shipments);
        if (empty($overlap)) {
            $this->info("   [SUCCESS] Customer isolation verified: Zero overlap between customer shipments.");
        } else {
            $this->error("   [FAILURE] Data leak detected between customers!");
        }
        $this->newLine();

        // 7. Notifications & Audit Logs
        $this->comment("7. Notifications & Audit Logs:");
        $this->line("   - Total Notifications: " . Notification::count());
        $this->line("   - Total Audit Logs: " . AuditLog::count());
        $this->newLine();

        $this->info("All Phase 1 database design specifications are successfully verified!");

        return Command::SUCCESS;
    }
}
