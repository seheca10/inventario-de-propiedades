<?php

namespace App\Support;

use App\Models\RegistroSistema;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Monolog\LogRecord;
use Throwable;

/**
 * Escribe en el registro del sistema (tabla system_logs).
 *
 * - error():     excepciones y Log::warning/error/critical (vía el canal de log
 *                "base_de_datos", ver App\Logging\ManejadorBaseDeDatos).
 * - cambio():    crear/editar/eliminar en los modelos con RegistraActividad.
 * - actividad(): acciones puntuales (p. ej. cambio de permisos de un rol).
 * - acceso():    login, logout, intentos fallidos, accesos denegados.
 *
 * Nunca lanza excepciones: si el registro falla (BD caída, tabla sin migrar),
 * la operación del usuario sigue como si nada. Oculta contraseñas, tokens y
 * firmas, y recorta textos largos.
 */
final class Registro
{
    /** Evita recursión: un fallo al escribir se reporta al log, que vuelve aquí. */
    private static bool $escribiendo = false;

    private const ETIQUETAS = [
        \App\Models\Inventario::class => 'Inventario',
        \App\Models\InventoryTemplate::class => 'Plantilla',
        \App\Models\FirmaInventario::class => 'Firma de inventario',
        \App\Models\PqrsTicket::class => 'Ticket PQRS',
        \App\Models\TicketQuote::class => 'Cotización',
        \App\Models\TicketAssignment::class => 'Asignación de ticket',
        \App\Models\TicketSchedule::class => 'Agenda de visita',
        \App\Models\Owner::class => 'Propietario',
        \App\Models\Tenant::class => 'Arrendatario',
        \App\Models\Apartment::class => 'Inmueble',
        \App\Models\Condominio::class => 'Condominio',
        \App\Models\Contractor::class => 'Contratista',
        \App\Models\User::class => 'Usuario',
        \App\Models\SystemSetting::class => 'Configuración',
    ];

    private const VERBOS = [
        'creado' => 'Creó',
        'actualizado' => 'Actualizó',
        'eliminado' => 'Eliminó',
        'restaurado' => 'Restauró',
    ];

    /** Campos cuyo valor nunca se guarda. */
    private const SENSIBLE = '/pass|token|secret|remember|firma|signature|api_key/i';

    /** Campos que no aportan en un cambio. */
    private const IGNORADOS = ['updated_at', 'created_at', 'deleted_at'];

    public static function error(LogRecord $record): void
    {
        $contexto = $record->context;
        $e = $contexto['exception'] ?? null;
        unset($contexto['exception']);

        if ($e instanceof Throwable) {
            $archivo = self::rutaRelativa($e->getFile());
            self::escribir([
                'tipo' => RegistroSistema::TIPO_ERROR,
                'nivel' => strtolower($record->level->getName()),
                'evento' => 'excepcion',
                'descripcion' => Str::limit($e->getMessage() !== '' ? $e->getMessage() : $record->message, 2000),
                'excepcion' => get_class($e),
                'archivo' => Str::limit($archivo, 490, ''),
                'linea' => $e->getLine(),
                'traza' => Str::limit(self::rutaRelativa($e->getTraceAsString()), 60000),
                'huella' => sha1(get_class($e) . '|' . $archivo . '|' . $e->getLine()),
                'propiedades' => $contexto ? self::limpiar($contexto) : null,
            ]);

            return;
        }

        self::escribir([
            'tipo' => RegistroSistema::TIPO_ERROR,
            'nivel' => strtolower($record->level->getName()),
            'evento' => 'log',
            'descripcion' => Str::limit($record->message, 2000),
            'huella' => sha1('log|' . $record->message),
            'propiedades' => $contexto ? self::limpiar($contexto) : null,
        ]);
    }

    /**
     * @param  'creado'|'actualizado'|'eliminado'|'restaurado'  $accion
     */
    public static function cambio(Model $modelo, string $accion): void
    {
        // Seeders, migraciones y comandos sin usuario: sería ruido.
        if (app()->runningInConsole() && ! auth()->check()) {
            return;
        }

        $propiedades = null;
        if ($accion === 'actualizado') {
            $cambios = array_diff_key($modelo->getChanges(), array_flip(self::IGNORADOS));
            if ($cambios === []) {
                return;
            }
            $propiedades = ['cambios' => []];
            foreach ($cambios as $campo => $nuevo) {
                $propiedades['cambios'][$campo] = [
                    'antes' => self::valor($campo, $modelo->getOriginal($campo)),
                    'despues' => self::valor($campo, $nuevo),
                ];
            }
        } elseif ($accion === 'creado') {
            $propiedades = ['valores' => self::limpiar(array_diff_key($modelo->getAttributes(), array_flip(self::IGNORADOS)))];
        }

        $etiqueta = self::ETIQUETAS[get_class($modelo)] ?? Str::headline(class_basename($modelo));
        $nombre = $modelo->getAttribute('nombre') ?? $modelo->getAttribute('name');

        self::escribir([
            'tipo' => RegistroSistema::TIPO_ACTIVIDAD,
            'nivel' => $accion === 'eliminado' ? 'notice' : 'info',
            'evento' => Str::snake(class_basename($modelo)) . '.' . $accion,
            'descripcion' => trim(self::VERBOS[$accion] . " {$etiqueta} #{$modelo->getKey()}" . (is_string($nombre) && $nombre !== '' ? " «{$nombre}»" : '')),
            'subject_type' => get_class($modelo),
            'subject_id' => $modelo->getKey(),
            'propiedades' => $propiedades,
        ]);
    }

    public static function actividad(string $evento, string $descripcion, ?Model $sujeto = null, array $propiedades = [], string $nivel = 'info'): void
    {
        self::escribir([
            'tipo' => RegistroSistema::TIPO_ACTIVIDAD,
            'nivel' => $nivel,
            'evento' => $evento,
            'descripcion' => $descripcion,
            'subject_type' => $sujeto ? get_class($sujeto) : null,
            'subject_id' => $sujeto?->getKey(),
            'propiedades' => $propiedades ? self::limpiar($propiedades) : null,
        ]);
    }

    /**
     * @param  User|null  $usuario  Para eventos donde auth() aún no tiene al usuario (Login).
     */
    public static function acceso(string $evento, string $descripcion, ?User $usuario = null, string $nivel = 'info', array $propiedades = []): void
    {
        self::escribir([
            'tipo' => RegistroSistema::TIPO_ACCESO,
            'nivel' => $nivel,
            'evento' => $evento,
            'descripcion' => $descripcion,
            'propiedades' => $propiedades ? self::limpiar($propiedades) : null,
        ], $usuario);
    }

    private static function escribir(array $datos, ?User $usuario = null): void
    {
        if (self::$escribiendo) {
            return;
        }
        self::$escribiendo = true;

        try {
            $usuario ??= self::usuarioActual();
            $datos += self::peticion();
            $datos['user_id'] = $usuario?->getKey();
            $datos['user_name'] = $usuario?->name;
            $datos['created_at'] = now();
            if (isset($datos['propiedades'])) {
                $datos['propiedades'] = json_encode($datos['propiedades'], JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
            }

            DB::table('system_logs')->insert($datos);
        } catch (Throwable) {
            // El registro nunca debe tumbar la operación del usuario.
        } finally {
            self::$escribiendo = false;
        }
    }

    private static function usuarioActual(): ?User
    {
        try {
            $usuario = auth()->user();

            return $usuario instanceof User ? $usuario : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array<string, string|null> */
    private static function peticion(): array
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            $argv = $_SERVER['argv'] ?? [];

            return ['metodo' => 'CLI', 'url' => Str::limit('artisan ' . implode(' ', array_slice($argv, 1)), 2000)];
        }

        try {
            $request = request();

            return [
                'metodo' => $request->method(),
                'url' => Str::limit(self::ocultarTokens($request->fullUrl()), 2000),
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            ];
        } catch (Throwable) {
            return [];
        }
    }

    /** Los enlaces públicos de PQRS llevan tokens secretos de 64 caracteres. */
    private static function ocultarTokens(string $url): string
    {
        return preg_replace('/[A-Za-z0-9]{32,}/', '[token]', $url) ?? $url;
    }

    private static function rutaRelativa(string $texto): string
    {
        return str_replace(base_path() . DIRECTORY_SEPARATOR, '', $texto);
    }

    private static function limpiar(array $datos): array
    {
        $limpio = [];
        foreach ($datos as $clave => $valor) {
            $limpio[$clave] = is_array($valor) && ! preg_match(self::SENSIBLE, (string) $clave)
                ? self::limpiar($valor)
                : self::valor((string) $clave, $valor);
        }

        return $limpio;
    }

    private static function valor(string $campo, mixed $valor): mixed
    {
        if ($valor === null || $valor === '') {
            return $valor;
        }
        if (preg_match(self::SENSIBLE, $campo)) {
            return '[oculto]';
        }
        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('Y-m-d H:i:s');
        }
        if (is_object($valor) || is_array($valor)) {
            $valor = is_object($valor) && method_exists($valor, '__toString') ? (string) $valor : json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        }
        if (is_string($valor) && mb_strlen($valor) > 300) {
            return '[texto de ' . mb_strlen($valor) . ' caracteres]';
        }

        return $valor;
    }
}
