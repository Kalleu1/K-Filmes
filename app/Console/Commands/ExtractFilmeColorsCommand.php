<?php

namespace App\Console\Commands;

use App\Models\Filme;
use App\Services\FilmeColorPaletteService;
use Illuminate\Console\Command;

class ExtractFilmeColorsCommand extends Command
{
    protected $signature = 'filmes:extract-colors
        {--user= : Filtrar por ID de usuário específico}
        {--limit=0 : Quantidade máxima de filmes a processar (0 = todos)}
        {--force : Reprocessa mesmo filmes que já possuem paleta na versão atual}
        {--dry-run : Apenas exibe quantos filmes seriam processados sem alterar o banco}';

    protected $description = 'Extrai e persiste a paleta de cores (v3) dos filmes cadastrados na biblioteca';

    public function handle(FilmeColorPaletteService $paletteService): int
    {
        $userId = $this->option('user');
        $limit = max(0, (int) $this->option('limit'));
        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');

        $query = Filme::query()->orderBy('id');

        if ($userId !== null && $userId !== '') {
            $query->where('user_id', (int) $userId);
        }

        $filmes = $query->get();

        $pending = $force
            ? $filmes
            : $filmes->filter(static fn (Filme $filme): bool => ! $filme->hasCurrentColorPalette())->values();

        if ($limit > 0) {
            $pending = $pending->take($limit)->values();
        }

        $total = $pending->count();

        if ($total === 0) {
            $this->info('Nenhum filme pendente de extração de paleta.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("[dry-run] {$total} filme(s) seriam processados.");

            return self::SUCCESS;
        }

        $this->info("Processando paleta v3 para {$total} filme(s)...");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $updated = 0;
        $fallbackOnly = 0;

        foreach ($pending as $filme) {
            $palette = $paletteService->extractForFilme($filme);

            if ($palette !== null) {
                $filme->color_palette = $palette;
                $filme->saveQuietly();
                $updated++;
            } else {
                $fallbackOnly++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Concluído! Atualizados: {$updated} | Sem imagem TMDB/ignorados: {$fallbackOnly}.");

        return self::SUCCESS;
    }
}
