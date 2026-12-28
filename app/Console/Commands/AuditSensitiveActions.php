<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Livewire\Component;
use ReflectionClass;
use ReflectionMethod;

/**
 * Point 18 (audit Stitch) — rapport de revue, JAMAIS bloquant, ne modifie rien : liste
 * chaque méthode publique « sensible » (nom commençant par delete/suspend/toggle/verify/
 * reject/resolve/markDisputed/confirm/cancel/refuse/archive/hide/changeRole) déclarée
 * directement sur un composant `app/Livewire/**`, indique si une vérification
 * d'autorisation SERVEUR est détectée — soit directement dans la méthode
 * ($this->authorize/Gate::/->can(/abort_unless/abort_if), soit via une Action déléguée
 * (app/Actions/**, en suivant handle()/execute()/__invoke()) — et si un test de tests/
 * semble l'appeler avec un utilisateur non autorisé.
 *
 * Par construction heuristique (lecture de source par regex, pas un vrai analyseur
 * statique) : un « NON » signale un point à vérifier humainement, jamais une conclusion
 * définitive ni une correction à appliquer automatiquement.
 */
class AuditSensitiveActions extends Command
{
    protected $signature = 'audit:sensitive-actions';

    protected $description = "Rapport de revue (non bloquant) : méthodes Livewire sensibles et leur autorisation serveur détectée";

    private const NAME_PATTERNS = [
        'delete', 'suspend', 'toggle', 'verify', 'reject', 'resolve', 'markDisputed',
        'confirm', 'cancel', 'refuse', 'archive', 'hide', 'changeRole',
    ];

    private const AUTH_PATTERNS = [
        '$this->authorize(',
        'Gate::',
        '->can(',
        'abort_unless(',
        'abort_if(',
    ];

    public function handle(): int
    {
        $rows = [];
        $flagged = [];

        foreach ($this->livewireComponents() as $class) {
            $reflection = new ReflectionClass($class);

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class) {
                    continue; // hérité de Livewire\Component, pas propre à ce composant
                }
                if (! $this->looksSensitive($method->getName())) {
                    continue;
                }

                $body = $this->methodSource($method);
                $visited = [$class.'::'.$method->getName() => true];
                [$authorized, $via, $evidence] = $this->detectAuthorization($body, $reflection, $visited);
                $testInfo = $this->findUnauthorizedTest($class, $method->getName());

                $rows[] = [
                    $class,
                    $method->getName().'()',
                    $authorized ? "Oui ({$via})" : 'NON',
                    $evidence,
                    $testInfo,
                ];

                if (! $authorized) {
                    $flagged[] = "{$class}::{$method->getName()}()";
                }
            }
        }

        usort($rows, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        $this->table(
            ['Composant', 'Méthode', 'Autorisation serveur', 'Preuve (extrait)', 'Test avec utilisateur non autorisé'],
            $rows,
        );

        $this->newLine();
        $this->line(count($rows).' méthode(s) sensible(s) trouvée(s) sur '.count($this->livewireComponents()).' composant(s) Livewire.');

        $this->newLine();
        if ($flagged) {
            $this->error('Aucune autorisation serveur détectée pour :');
            foreach ($flagged as $f) {
                $this->line("  - {$f}");
            }
        } else {
            $this->info('Toutes les méthodes sensibles trouvées ont une autorisation serveur détectée (heuristique).');
        }

        $this->newLine();
        $this->comment(
            'Rapport de revue uniquement — lecture de source heuristique (regex), pas un analyseur '.
            "statique complet, et ne remplace pas une relecture humaine. N'applique et ne propose ".
            'aucune correction automatique : une ligne marquée "NON" est à faire valider avant tout code.',
        );

        return self::SUCCESS;
    }

    /** @return array<int, class-string<Component>> */
    private function livewireComponents(): array
    {
        static $classes = null;

        if ($classes !== null) {
            return $classes;
        }

        $classes = [];
        $base = str_replace('\\', '/', app_path('Livewire'));

        foreach (File::allFiles($base) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $full = str_replace('\\', '/', $file->getPathname());
            $relative = substr($full, strlen($base) + 1);
            $class = 'App\\Livewire\\'.str_replace('/', '\\', substr($relative, 0, -4));

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Component::class)) {
                continue;
            }

            $classes[] = $class;
        }

        sort($classes);

        return $classes;
    }

    private function looksSensitive(string $method): bool
    {
        foreach (self::NAME_PATTERNS as $pattern) {
            if (str_starts_with(strtolower($method), strtolower($pattern))) {
                return true;
            }
        }

        return false;
    }

    private function methodSource(ReflectionMethod $method): string
    {
        $lines = file($method->getFileName());
        $start = $method->getStartLine() - 1;
        $length = $method->getEndLine() - $start;

        return implode('', array_slice($lines, $start, $length));
    }

    /**
     * @param  array<string, bool>  $visited  clé "Classe::méthode" déjà explorée — évite toute
     *                                        boucle entre méthodes qui s'appellent mutuellement.
     * @return array{0: bool, 1: string, 2: string} [autorisé, commentaire, extrait de preuve]
     */
    private function detectAuthorization(string $body, ReflectionClass $reflection, array &$visited): array
    {
        if ($evidence = $this->firstMatchingLine($body, self::AUTH_PATTERNS)) {
            return [true, 'direct', $evidence];
        }

        // Suit les appels `$this->xxx(...)` vers d'AUTRES méthodes de la MÊME classe — un
        // petit orchestrateur privé partagé par plusieurs actions sensibles (ex.
        // Connect\Show::applyTransition(), appelé par cancel()/refuse(), qui contient LUI
        // le $this->authorize() réel) sinon systématiquement raté.
        if (preg_match_all('/\$this->(\w+)\(/', $body, $m)) {
            foreach (array_unique($m[1]) as $calledMethod) {
                $key = $reflection->getName().'::'.$calledMethod;
                if (isset($visited[$key]) || ! $reflection->hasMethod($calledMethod)) {
                    continue;
                }

                $calledReflection = $reflection->getMethod($calledMethod);
                if ($calledReflection->getDeclaringClass()->getName() !== $reflection->getName()) {
                    continue; // hérité de Livewire\Component (dispatch/validate/reset/...), pas à suivre
                }

                $visited[$key] = true;
                $calledBody = $this->methodSource($calledReflection);
                [$ok, $via, $evidence] = $this->detectAuthorization($calledBody, $reflection, $visited);

                if ($ok) {
                    $wrapper = "via \$this->{$calledMethod}()";
                    return [true, $via === 'direct' ? $wrapper : "{$wrapper} {$via}", $evidence];
                }
            }
        }

        // Délégation à une Action (app/Actions/**) : pour chaque `use App\Actions\Xxx;`
        // importé dans le fichier, si le corps de la méthode l'instancie/l'appelle, on
        // suit son handle()/execute()/__invoke() et on y cherche les mêmes motifs.
        foreach ($this->actionImports($reflection) as $short => $fqcn) {
            if (! preg_match('/\b'.preg_quote($short, '/').'\b\s*(::|\()/', $body)) {
                continue;
            }
            if (! class_exists($fqcn)) {
                continue;
            }

            $actionReflection = new ReflectionClass($fqcn);

            foreach (['handle', 'execute', '__invoke'] as $methodName) {
                if (! $actionReflection->hasMethod($methodName)) {
                    continue;
                }

                $actionBody = $this->methodSource($actionReflection->getMethod($methodName));

                if ($evidence = $this->firstMatchingLine($actionBody, self::AUTH_PATTERNS)) {
                    return [true, "via {$short}::{$methodName}()", $evidence];
                }
            }
        }

        return [false, '', ''];
    }

    /** @param array<int, string> $patterns */
    private function firstMatchingLine(string $body, array $patterns): ?string
    {
        foreach (explode("\n", $body) as $line) {
            foreach ($patterns as $pattern) {
                if (str_contains($line, $pattern)) {
                    return \Illuminate\Support\Str::limit(trim($line), 70);
                }
            }
        }

        return null;
    }

    /** @return array<string, class-string> nom court => FQCN, imports `App\Actions\*` du fichier */
    private function actionImports(ReflectionClass $reflection): array
    {
        $imports = [];

        foreach (file($reflection->getFileName()) as $line) {
            if (preg_match('/^use\s+(App\\\\Actions\\\\[\w\\\\]+);/', trim($line), $m)) {
                $fqcn = $m[1];
                $imports[class_basename($fqcn)] = $fqcn;
            }
        }

        return $imports;
    }

    private function findUnauthorizedTest(string $class, string $method): string
    {
        $short = class_basename($class);
        $hits = [];

        foreach (File::allFiles(base_path('tests')) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $content = File::get($file->getPathname());

            if (! str_contains($content, $short)) {
                continue;
            }
            if (! preg_match('/->call\(\s*[\'"]'.preg_quote($method, '/').'[\'"]/', $content)) {
                continue;
            }

            $hasForbiddenAssertion = (bool) preg_match('/assertForbidden|assertUnauthorized|assertStatus\(\s*403\s*\)/', $content);
            $hasUnauthorizedTestName = (bool) preg_match('/function\s+test_\w*(cannot|forbidden|unauthor|tiers|intrus|another|autre_|non_autor)/i', $content);

            if ($hasForbiddenAssertion || $hasUnauthorizedTestName) {
                $hits[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        $hits = array_unique($hits);

        return $hits ? 'Oui — '.implode(', ', $hits) : 'Aucun trouvé';
    }
}
