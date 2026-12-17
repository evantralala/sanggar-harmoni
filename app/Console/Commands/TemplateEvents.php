<?php

namespace App\Console\Commands;

use App\Models\Concert;
use App\Support\ConcertDefaults;
use Illuminate\Console\Command;

class TemplateEvents extends Command
{
    protected $signature = 'event:template';

    protected $description = 'Tambahkan semua template sebagai event draft di daftar Event';

    public function handle(): int
    {
        foreach (ConcertDefaults::TEMPLATES as $key => $label) {
            $name = 'Template: ' . $label;
            if (Concert::query()->where('name', $name)->exists()) {
                $this->line("Sudah ada: {$name}");
                continue;
            }
            $data = ConcertDefaults::template($key);
            if (!$data) {
                $this->error("Template rusak: {$key}");
                continue;
            }
            $event = Concert::create(['name' => $name, 'data' => Concert::withIdentity($data), 'is_live' => false]);
            $tickets = ConcertDefaults::templateTickets($key);
            if ($tickets) $event->forceFill(['tickets' => $tickets])->save();
            $this->info("Dibuat: {$name}");
        }
        return self::SUCCESS;
    }
}
