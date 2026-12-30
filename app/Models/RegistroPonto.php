<?php

namespace App\Models;

use DateTimeImmutable;

/** Um dia de trabalho: até quatro marcações. */
class RegistroPonto
{
    public const MARCACOES = [
        'entrada' => 'Entrada',
        'saida_intervalo' => 'Saída para intervalo',
        'retorno_intervalo' => 'Retorno do intervalo',
        'saida' => 'Saída',
    ];

    public $id;
    public $usuarioId;
    public $data;
    public $entrada;
    public $saida_intervalo;
    public $retorno_intervalo;
    public $saida;

    public static function deLinha(array $l): self
    {
        $r = new self();
        $r->id = isset($l['id']) ? (int) $l['id'] : null;
        $r->usuarioId = (int) $l['usuario_id'];
        $r->data = $l['data'];
        foreach (array_keys(self::MARCACOES) as $campo) {
            $r->$campo = $l[$campo] ?? null;
        }

        return $r;
    }

    public function completo(): bool
    {
        return $this->saida !== null;
    }

    public function proximaMarcacao(): ?string
    {
        if ($this->completo()) {
            return null;
        }
        foreach (array_keys(self::MARCACOES) as $campo) {
            if ($this->$campo === null) {
                return $campo;
            }
        }

        return null;
    }

    public function ultimaMarcacao(): ?string
    {
        $ultima = null;
        foreach (array_keys(self::MARCACOES) as $campo) {
            if ($this->$campo !== null) {
                $ultima = $this->$campo;
            }
        }

        return $ultima;
    }

    /** Minutos de períodos já fechados (segundos são desconsiderados). */
    public function minutosTrabalhados(): int
    {
        if ($this->entrada === null) {
            return 0;
        }
        if ($this->saida_intervalo === null) {
            return $this->saida === null ? 0 : self::minutosEntre($this->entrada, $this->saida);
        }
        $total = self::minutosEntre($this->entrada, $this->saida_intervalo);
        if ($this->retorno_intervalo !== null && $this->saida !== null) {
            $total += self::minutosEntre($this->retorno_intervalo, $this->saida);
        }

        return $total;
    }

    public function hora(string $campo): string
    {
        return $this->$campo === null ? '—' : (new DateTimeImmutable($this->$campo))->format('H:i');
    }

    private static function minutosEntre(string $de, string $ate): int
    {
        $inicio = intdiv((new DateTimeImmutable($de))->getTimestamp(), 60);
        $fim = intdiv((new DateTimeImmutable($ate))->getTimestamp(), 60);

        return max(0, $fim - $inicio);
    }
}
