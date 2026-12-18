<?php

namespace App\Filament\Admin\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

class GitSyncPage extends Page
{
    protected string $view = 'filament.admin.pages.git-sync-page';
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-arrow-path';
    protected static \UnitEnum|string|null $navigationGroup = 'Sistema';
    protected static ?string $navigationLabel = 'Sincronização GitHub';
    protected static ?string $title = 'Sincronização GitHub';
    protected static ?int $navigationSort = 99;

    public string $branch = 'main';
    public string $lastCommit = '-';
    public string $remoteUrl = '-';
    public array $changedFiles = [];
    public array $aheadCommits = [];
    public array $behindCommits = [];
    public string $commitMessage = '';
    public string $commandOutput = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'isAdmin')) {
            return (bool) $user->isAdmin();
        }
        return in_array(
            strtolower((string) ($user->role ?? '')),
            ['admin', 'administrador', 'super_admin'],
            true
        );
    }

    public function mount(): void
    {
        $this->refreshStatus();
    }

    protected function resolveHomeDir(): string
    {
        $home = getenv('HOME') ?: '';
        if ($home === '' && function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $info = @posix_getpwuid(@posix_geteuid());
            $home = $info['dir'] ?? '';
        }
        if ($home === '' && preg_match('#^(/home/[^/]+)#', base_path(), $m)) {
            $home = $m[1];
        }
        return $home;
    }

    protected function runGit(array $args, int $timeout = 60): array
    {
        $base = base_path();
        $home = $this->resolveHomeDir();
        $env = [
            'HOME' => $home,
            'PATH' => '/usr/local/bin:/usr/bin:/bin',
        ];

        $keyPath = $home !== '' ? ($home . '/.ssh/id_rsa') : '';
        if ($keyPath !== '' && is_file($keyPath)) {
            $env['GIT_SSH_COMMAND'] = sprintf(
                'ssh -i %s -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new',
                escapeshellarg($keyPath)
            );
        }

        $cmd = array_merge(['git', '-c', 'safe.directory=' . $base], $args);
        $process = new Process($cmd, $base, $env, null, $timeout);
        $process->run();

        return [
            'ok' => $process->isSuccessful(),
            'out' => trim($process->getOutput()),
            'err' => trim($process->getErrorOutput()),
            'full' => trim($process->getOutput() . "\n" . $process->getErrorOutput()),
        ];
    }

    public function refreshStatus(): void
    {
        $b = $this->runGit(['rev-parse', '--abbrev-ref', 'HEAD']);
        $this->branch = ($b['ok'] && $b['out'] !== '') ? $b['out'] : 'main';

        $r = $this->runGit(['remote', 'get-url', 'origin']);
        $this->remoteUrl = ($r['ok'] && $r['out'] !== '') ? $r['out'] : '-';

        $l = $this->runGit(['log', '-1', '--pretty=format:%h — %s (%cr)']);
        $this->lastCommit = ($l['ok'] && $l['out'] !== '') ? $l['out'] : '-';

        $st = $this->runGit(['status', '--porcelain']);
        $this->changedFiles = ($st['ok'] && $st['out'] !== '')
            ? array_values(array_filter(explode("\n", $st['out'])))
            : [];

        $upstream = 'origin/' . $this->branch;
        $upCheck = $this->runGit(['rev-parse', '--abbrev-ref', '--symbolic-full-name', '@{u}']);
        if ($upCheck['ok'] && $upCheck['out'] !== '') {
            $upstream = $upCheck['out'];
        }

        $ahead = $this->runGit(['log', "{$upstream}..HEAD", '--oneline']);
        $this->aheadCommits = ($ahead['ok'] && $ahead['out'] !== '')
            ? array_values(array_filter(explode("\n", $ahead['out'])))
            : [];

        $behind = $this->runGit(['log', "HEAD..{$upstream}", '--oneline']);
        $this->behindCommits = ($behind['ok'] && $behind['out'] !== '')
            ? array_values(array_filter(explode("\n", $behind['out'])))
            : [];
    }

    public function checkRemote(): void
    {
        $res = $this->runGit(['fetch', 'origin', '--prune']);
        $this->commandOutput = '$ git fetch origin --prune' . "\n" . ($res['full'] ?: 'OK (sem alterações remotas).');
        $this->refreshStatus();

        Notification::make()
            ->title($res['ok'] ? 'GitHub verificado' : 'Erro ao consultar GitHub')
            ->body($res['ok']
                ? sprintf('%d commit(s) local(is) pendente(s) | %d novo(s) no GitHub.', count($this->aheadCommits), count($this->behindCommits))
                : ($res['err'] ?: 'Falha na conexão SSH.'))
            ->{$res['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function pushOnly(): void
    {
        $this->refreshStatus();
        if (count($this->aheadCommits) === 0) {
            Notification::make()->title('Nenhum commit pendente de envio')->warning()->send();
            return;
        }

        $res = $this->runGit(['push', 'origin', $this->branch]);
        $this->commandOutput = "\$ git push origin {$this->branch}\n" . ($res['full'] ?: 'Push concluído.');
        $this->refreshStatus();

        Notification::make()
            ->title($res['ok'] ? 'Commits enviados para o GitHub' : 'Erro ao enviar commits')
            ->body($res['ok'] ? 'Sincronização concluída.' : ($res['err'] ?: 'Verifique o log abaixo.'))
            ->{$res['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function commitAndPush(): void
    {
        $this->refreshStatus();
        if (count($this->changedFiles) === 0) {
            Notification::make()->title('Nenhum arquivo modificado para commitar')->warning()->send();
            return;
        }

        $msg = trim($this->commitMessage);
        if ($msg === '') {
            $msg = 'Atualização via painel admin (' . now()->format('d/m/Y H:i') . ')';
        }

        $logs = [];
        $add = $this->runGit(['add', '-A']);
        $logs[] = '$ git add -A' . ($add['full'] ? "\n" . $add['full'] : '');

        $commit = $this->runGit(['commit', '-m', $msg]);
        $logs[] = '$ git commit -m ' . escapeshellarg($msg) . "\n" . $commit['full'];

        if (! $commit['ok']) {
            $this->commandOutput = implode("\n\n", $logs);
            $this->refreshStatus();
            Notification::make()->title('Falha ao criar commit')->body($commit['err'] ?: 'Veja o log.')->danger()->send();
            return;
        }

        $push = $this->runGit(['push', 'origin', $this->branch]);
        $logs[] = "\$ git push origin {$this->branch}\n" . ($push['full'] ?: 'Push concluído.');

        $this->commandOutput = implode("\n\n", $logs);
        $this->commitMessage = '';
        $this->refreshStatus();

        Notification::make()
            ->title($push['ok'] ? 'Alterações commitadas e enviadas' : 'Commit local salvo, mas o push falhou')
            ->{$push['ok'] ? 'success' : 'warning'}()
            ->send();
    }

    public function pullUpdates(): void
    {
        $this->refreshStatus();
        if (count($this->changedFiles) > 0) {
            Notification::make()
                ->title('Existem arquivos locais não commitados')
                ->body('Salve/envie suas alterações locais antes de puxar atualizações do GitHub.')
                ->warning()
                ->send();
            return;
        }

        $logs = [];
        $pull = $this->runGit(['pull', '--ff-only', 'origin', $this->branch]);
        $logs[] = "\$ git pull --ff-only origin {$this->branch}\n" . ($pull['full'] ?: 'Atualizado.');

        if ($pull['ok']) {
            Artisan::call('migrate', ['--force' => true]);
            $logs[] = '$ php artisan migrate --force' . "\n" . trim(Artisan::output());

            Artisan::call('optimize:clear');
            $logs[] = '$ php artisan optimize:clear' . "\n" . trim(Artisan::output());
        }

        $this->commandOutput = implode("\n\n", $logs);
        $this->refreshStatus();

        Notification::make()
            ->title($pull['ok'] ? 'Painel atualizado com sucesso' : 'Erro ao puxar atualizações')
            ->body($pull['ok'] ? 'Código, migrations e caches atualizados.' : ($pull['err'] ?: 'Verifique divergências de histórico.'))
            ->{$pull['ok'] ? 'success' : 'danger'}()
            ->send();
    }

    public function clearCaches(): void
    {
        Artisan::call('optimize:clear');
        $this->commandOutput = '$ php artisan optimize:clear' . "\n" . trim(Artisan::output());
        Notification::make()->title('Caches limpos com sucesso')->success()->send();
    }
}