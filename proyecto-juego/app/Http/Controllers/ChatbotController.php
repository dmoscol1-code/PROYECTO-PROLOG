<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    protected array $personajes = [
        'Elara' => ['nivel' => 5, 'vida' => 100],
        'Kael' => ['nivel' => 3, 'vida' => 80],
        'Rin' => ['nivel' => 7, 'vida' => 120],
        'Rocky' => ['nivel' => 8, 'vida' => 110],
        'Murdoc' => ['nivel' => 4, 'vida' => 90],
        'Loona' => ['nivel' => 3, 'vida' => 90],
    ];

    protected array $misiones = [
        'm1' => ['nombre' => 'Bosque de Sombras', 'dificultad' => 2, 'xp' => 50],
        'm2' => ['nombre' => 'Cueva del Dragón', 'dificultad' => 5, 'xp' => 120],
        'm3' => ['nombre' => 'Torre Arcana', 'dificultad' => 7, 'xp' => 200],
    ];

    protected array $inventarios = [
        'Elara' => ['espada', 'escudo', 'pocion'],
        'Kael' => ['arco', 'flechas'],
        'Rin' => ['varita', 'grimorio', 'pocion', 'amuleto'],
        'Rocky' => ['hacha', 'grimorio', 'pocion', 'amuleto'],
        'Murdoc' => ['ballesta', 'grimorio', 'pocion', 'amuleto'],
        'Loona' => ['escudo', 'grimorio', 'pocion', 'amuleto'],
    ];

    protected array $fuerzaArma = [
        'espada' => 10,
        'arco' => 13,
        'varita' => 8,
        'hacha' => 16,
        'ballesta' => 12,
        'escudo' => 6,
        'pistola' => 100,
    ];

    protected array $enemigos = [
        'goblin' => 30,
        'ogro' => 70,
        'dragon' => 100,
    ];

    public function index(Request $request)
    {
        if ($request->query('clear') === '1') {
            session()->forget('chat_history');
        }

        return view('chatbot', [
            'history' => session('chat_history', []),
            'examples' => $this->exampleInstructions(),
        ]);
    }

    public function handle(Request $request)
    {
        $instruction = trim($request->input('instruction', ''));
        $history = session('chat_history', []);

        if ($instruction === '') {
            $history[] = ['role' => 'user', 'text' => ''];
            $history[] = ['role' => 'bot', 'text' => 'Por favor ingresa una instrucción válida. Ejemplos: mostrar personajes, ver inventario de Elara, atacar goblin con Kael.'];
            session(['chat_history' => $history]);

            return redirect()->route('chatbot.index');
        }

        $history[] = ['role' => 'user', 'text' => $instruction];
        $history[] = ['role' => 'bot', 'text' => $this->simulateInstruction($instruction)];
        session(['chat_history' => $history]);

        return redirect()->route('chatbot.index');
    }

    protected function simulateInstruction(string $instruction): string
    {
        $text = mb_strtolower($instruction, 'UTF-8');

        if (str_contains($text, 'limpiar') || str_contains($text, 'clear')) {
            return 'Escribe en el campo para simular una consulta. Usa el botón de Borrar historial para reiniciar la conversación.';
        }

        if (str_contains($text, 'personaje') || str_contains($text, 'personajes') || str_contains($text, 'mostrar personajes') || str_contains($text, 'listar personajes')) {
            return $this->formatQuery('personaje(Personaje, Nivel, Vida).', $this->listCharacters());
        }

        if (str_contains($text, 'mision') || str_contains($text, 'misión') || str_contains($text, 'misiones') || str_contains($text, 'mostrar misiones')) {
            return $this->formatQuery('mision(ID, Nombre, Dificultad, XP).', $this->listMissions());
        }

        if (preg_match('/inventario\s+(?:de\s+)?([a-záéíóúñ]+)/iu', $instruction, $matches)) {
            return $this->inventoryQuery($matches[1]);
        }

        if (preg_match('/(?:puede|acepta|aceptar).+?([a-záéíóúñ]+).+m(?:isi[oó]n|ision)\s*([a-z0-9]+)/iu', $instruction, $matches)) {
            return $this->missionAcceptQuery($matches[1], $matches[2]);
        }

        if (preg_match('/atacar\s+([a-záéíóúñ]+)\s+(?:a|al)\s+([a-záéíóúñ]+)/iu', $instruction, $matches)) {
            return $this->attackQuery($matches[1], $matches[2]);
        }

        if (preg_match('/atacar\s+([a-záéíóúñ]+)\s+con\s+([a-záéíóúñ]+)/iu', $instruction, $matches)) {
            return $this->attackQuery($matches[2], $matches[1]);
        }

        if (str_contains($text, 'reporte') && str_contains($text, 'misi')) {
            return $this->missionReportQuery($instruction);
        }

        if (str_contains($text, 'equipo') && (str_contains($text, 'derrota') || str_contains($text, 'atacan') || str_contains($text, 'venc'))) {
            return $this->teamAttackQuery($instruction);
        }

        if (str_contains($text, 'reporte') && str_contains($text, 'combate')) {
            return $this->combatReportQuery($instruction);
        }

        return $this->formatQuery('Consulta no reconocida.', 'No se pudo armar una consulta válida. Prueba con: "mostrar personajes", "inventario de Elara", "atacar goblin con Kael", "reporte de misión Elara, Rocky m1".');
    }

    protected function listCharacters(): string
    {
        $lines = [];

        foreach ($this->personajes as $nombre => $datos) {
            $lines[] = sprintf('%s — nivel %d, vida %d', $nombre, $datos['nivel'], $datos['vida']);
        }

        return implode("\n", $lines);
    }

    protected function listMissions(): string
    {
        $lines = [];

        foreach ($this->misiones as $id => $datos) {
            $lines[] = sprintf('%s — %s (dificultad %d, %d XP)', strtoupper($id), $datos['nombre'], $datos['dificultad'], $datos['xp']);
        }

        return implode("\n", $lines);
    }

    protected function inventoryQuery(string $name): string
    {
        $name = ucfirst(mb_strtolower($name, 'UTF-8'));

        if (! array_key_exists($name, $this->inventarios)) {
            return $this->formatQuery("inventario($name, Inventario).", "No existe el personaje $name en la base de datos.");
        }

        $items = implode(', ', $this->inventarios[$name]);

        return $this->formatQuery("inventario($name, Inventario).", "$name tiene: $items.");
    }

    protected function missionAcceptQuery(string $name, string $missionId): string
    {
        $name = ucfirst(mb_strtolower($name, 'UTF-8'));
        $missionId = mb_strtolower($missionId, 'UTF-8');

        if (! array_key_exists($name, $this->personajes)) {
            return $this->formatQuery("puede_aceptar($name, $missionId).", "No existe el personaje $name.");
        }

        if (! array_key_exists($missionId, $this->misiones)) {
            return $this->formatQuery("puede_aceptar($name, $missionId).", "No existe la misión $missionId.");
        }

        $personaje = $this->personajes[$name];
        $mision = $this->misiones[$missionId];
        $acepta = $personaje['nivel'] >= $mision['dificultad'];
        $consulta = sprintf('puede_aceptar(%s, %s).', $name, $missionId);
        $resultado = $acepta
            ? sprintf('%s puede aceptar %s porque nivel %d >= dificultad %d.', $name, $missionId, $personaje['nivel'], $mision['dificultad'])
            : sprintf('%s no puede aceptar %s porque nivel %d < dificultad %d.', $name, $missionId, $personaje['nivel'], $mision['dificultad']);

        return $this->formatQuery($consulta, $resultado);
    }

    protected function attackQuery(string $hero, string $enemy): string
    {
        $hero = ucfirst(mb_strtolower($hero, 'UTF-8'));
        $enemy = mb_strtolower($enemy, 'UTF-8');
        $consulta = sprintf('ejecutar_ataque(%s, %s, Resultado).', $hero, $enemy);

        if (! array_key_exists($hero, $this->personajes)) {
            return $this->formatQuery($consulta, "No existe el personaje $hero.");
        }

        if (! array_key_exists($enemy, $this->enemigos)) {
            return $this->formatQuery($consulta, "No existe el enemigo $enemy.");
        }

        $inventario = $this->inventarios[$hero] ?? [];
        $arma = $this->findWeapon($inventario);

        if ($arma === null) {
            return $this->formatQuery($consulta, "$hero no tiene un arma disponible para atacar.");
        }

        $fuerza = $this->fuerzaArma[$arma] ?? 0;
        $nivel = $this->personajes[$hero]['nivel'];
        $ataque = $nivel * $fuerza;
        $vida = $this->enemigos[$enemy];
        $victoria = $ataque >= $vida;
        $resultado = $victoria ? 'victoria' : 'derrota';
        $mensaje = $victoria
            ? sprintf('%s ataca con %s (%d fuerza) y derrota al %s. Ataque=%d, vida=%d.', $hero, $arma, $fuerza, $enemy, $ataque, $vida)
            : sprintf('%s ataca con %s (%d fuerza) y no derrota al %s. Ataque=%d, vida=%d.', $hero, $arma, $fuerza, $enemy, $ataque, $vida);

        return $this->formatQuery($consulta, "$mensaje Resultado=$resultado.");
    }

    protected function missionReportQuery(string $instruction): string
    {
        $heroes = $this->extractHeroNames($instruction);
        $missionId = $this->extractMissionId($instruction);

        if (count($heroes) === 0) {
            return $this->formatQuery('generar_reporte(Personajes, Mision, Mensaje).', 'No se encontraron personajes válidos en la instrucción.');
        }

        if ($missionId === null) {
            return $this->formatQuery('generar_reporte(Personajes, ID_Mision, Mensaje).', 'No se encontró una misión válida. Usa m1, m2 o m3.');
        }

        $invalid = array_filter($heroes, fn ($nombre) => ! array_key_exists($nombre, $this->personajes));
        if (! empty($invalid)) {
            return $this->formatQuery('generar_reporte(Personajes, ' . $missionId . ', Mensaje).', 'Personajes inválidos: ' . implode(', ', $invalid));
        }

        $mision = $this->misiones[$missionId];
        $noPueden = array_filter($heroes, fn ($nombre) => ! $this->personajePuedeAceptarMision($nombre, $missionId));

        if (! empty($noPueden)) {
            return $this->formatQuery('generar_reporte(' . implode(', ', $heroes) . ', ' . $missionId . ', Mensaje).', 'El equipo no puede completar la misión porque los siguientes personajes no cumplen la dificultad: ' . implode(', ', $noPueden));
        }

        $consulta = sprintf('generar_reporte([%s], %s, Mensaje).', implode(', ', $heroes), $missionId);
        $mensaje = sprintf('%s pueden completar %s por %d xp.', implode(', ', $heroes), $mision['nombre'], $mision['xp']);

        return $this->formatQuery($consulta, $mensaje);
    }

    protected function combatReportQuery(string $instruction): string
    {
        $heroes = $this->extractHeroNames($instruction);
        $enemy = $this->extractEnemyName($instruction);

        if ($enemy === null) {
            return $this->formatQuery('generar_reporte_combate(Personaje, Enemigo, Mensaje).', 'No se identificó el enemigo.');
        }

        if (count($heroes) === 0) {
            return $this->formatQuery('generar_reporte_combate(Personaje, ' . $enemy . ', Mensaje).', 'No se identificó ningún personaje.');
        }

        if (count($heroes) === 1) {
            return $this->attackQuery($heroes[0], $enemy);
        }

        $resultados = [];
        foreach ($heroes as $hero) {
            $resultados[] = $this->simpleAttackMessage($hero, $enemy);
        }

        return $this->formatQuery('generar_reporte_combate_equipos([' . implode(', ', $heroes) . '], ' . $enemy . ', Mensajes).', implode("\n", $resultados));
    }

    protected function teamAttackQuery(string $instruction): string
    {
        $heroes = $this->extractHeroNames($instruction);
        $enemy = $this->extractEnemyName($instruction);

        if ($enemy === null) {
            return $this->formatQuery('equipo_derrota(Equipo, Enemigo).', 'No se identificó el enemigo.');
        }

        if (count($heroes) < 2) {
            return $this->formatQuery('equipo_derrota([Personaje], ' . $enemy . ').', 'Se requiere un equipo de al menos dos personajes.');
        }

        $invalid = array_filter($heroes, fn ($nombre) => ! array_key_exists($nombre, $this->personajes));
        if (! empty($invalid)) {
            return $this->formatQuery('equipo_derrota([' . implode(', ', $heroes) . '], ' . $enemy . ').', 'Personajes inválidos: ' . implode(', ', $invalid));
        }

        $reportes = array_map(fn ($hero) => $this->simpleAttackMessage($hero, $enemy), $heroes);
        $consulta = sprintf('equipo_derrota([%s], %s).', implode(', ', $heroes), $enemy);
        $pueden = array_reduce($heroes, fn ($carry, $hero) => $carry && $this->simpleAttackResult($hero, $enemy) === 'victoria', true);
        $resumen = $pueden ? 'El equipo puede derrotar al enemigo.' : 'El equipo no puede derrotar al enemigo en conjunto.';

        return $this->formatQuery($consulta, implode("\n", $reportes) . "\n" . $resumen);
    }

    protected function formatQuery(string $query, string $message): string
    {
        return "Consulta: $query\nResultado:\n$message";
    }

    protected function findWeapon(array $items): ?string
    {
        foreach ($items as $item) {
            if (array_key_exists($item, $this->fuerzaArma)) {
                return $item;
            }
        }

        return null;
    }

    protected function extractHeroNames(string $text): array
    {
        $found = [];

        foreach (array_keys($this->personajes) as $hero) {
            if (str_contains($text, mb_strtolower($hero, 'UTF-8'))) {
                $found[] = $hero;
            }
        }

        return array_values(array_unique($found));
    }

    protected function extractEnemyName(string $text): ?string
    {
        foreach (array_keys($this->enemigos) as $enemy) {
            if (str_contains($text, $enemy)) {
                return $enemy;
            }
        }

        return null;
    }

    protected function extractMissionId(string $text): ?string
    {
        if (preg_match('/\b(m[0-9]+)\b/iu', $text, $matches)) {
            $id = mb_strtolower($matches[1], 'UTF-8');
            return array_key_exists($id, $this->misiones) ? $id : null;
        }

        return null;
    }

    protected function personajePuedeAceptarMision(string $name, string $missionId): bool
    {
        return $this->personajes[$name]['nivel'] >= $this->misiones[$missionId]['dificultad'];
    }

    protected function simpleAttackMessage(string $hero, string $enemy): string
    {
        $attackResult = $this->simpleAttackResult($hero, $enemy);
        $arma = $this->findWeapon($this->inventarios[$hero] ?? []);
        $mensaje = $arma
            ? sprintf('%s ataca con %s y %s al %s.', $hero, $arma, $attackResult === 'victoria' ? 'derrota' : 'no derrota', $enemy)
            : sprintf('%s no tiene arma para atacar al %s.', $hero, $enemy);

        return $mensaje;
    }

    protected function simpleAttackResult(string $hero, string $enemy): string
    {
        $arma = $this->findWeapon($this->inventarios[$hero] ?? []);

        if ($arma === null) {
            return 'derrota';
        }

        $fuerza = $this->fuerzaArma[$arma] ?? 0;
        $ataque = $this->personajes[$hero]['nivel'] * $fuerza;
        $vida = $this->enemigos[$enemy];

        return $ataque >= $vida ? 'victoria' : 'derrota';
    }

    protected function exampleInstructions(): array
    {
        return [
            'mostrar personajes',
            'mostrar misiones',
            'ver inventario de Elara',
            '¿Puede Elara aceptar m2?',
            'atacar goblin con Kael',
            'reporte de misión Elara, Rocky m1',
            'equipo Elara, Rocky derrota ogro',
        ];
    }
}
