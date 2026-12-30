<?php

namespace App\Services;

use DateTimeImmutable;

/** Feriados nacionais e dias de descanso (sábado e domingo, escala 5x2). */
class Calendario
{
    private $cache = [];

    /** @return array<string,string> data (Y-m-d) => nome */
    public function feriados(int $ano): array
    {
        if (!isset($this->cache[$ano])) {
            $lista = [
                "$ano-01-01" => 'Confraternização Universal',
                $this->pascoa($ano)->modify('-2 days')->format('Y-m-d') => 'Sexta-feira Santa',
                "$ano-04-21" => 'Tiradentes',
                "$ano-05-01" => 'Dia do Trabalho',
                "$ano-09-07" => 'Independência do Brasil',
                "$ano-10-12" => 'Nossa Senhora Aparecida',
                "$ano-11-02" => 'Finados',
                "$ano-11-15" => 'Proclamação da República',
                "$ano-11-20" => 'Consciência Negra',
                "$ano-12-25" => 'Natal',
            ];
            ksort($lista);
            $this->cache[$ano] = $lista;
        }

        return $this->cache[$ano];
    }

    public function feriado(DateTimeImmutable $data): ?string
    {
        return $this->feriados((int) $data->format('Y'))[$data->format('Y-m-d')] ?? null;
    }

    public function descanso(DateTimeImmutable $data): bool
    {
        return (int) $data->format('N') >= 6;
    }

    public function diaUtil(DateTimeImmutable $data): bool
    {
        return !$this->descanso($data) && $this->feriado($data) === null;
    }

    private function pascoa(int $ano): DateTimeImmutable
    {
        $a = $ano % 19;
        $b = intdiv($ano, 100);
        $c = $ano % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ano, $mes, $dia));
    }
}
