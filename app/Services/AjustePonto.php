<?php

namespace App\Services;

use DateTimeImmutable;

/** Converte os horários digitados pelo RH em marcações válidas. */
class AjustePonto
{
    /**
     * @param array<string,string> $horarios campo => 'HH:MM' ou ''
     * @return array<string,?string> campo => 'Y-m-d H:i:s' (virada de dia incluída)
     */
    public static function montar(string $data, array $horarios, DateTimeImmutable $agora): array
    {
        $preenchidos = array_keys(array_filter($horarios, static function ($h) {
            return $h !== '';
        }));
        $validos = [
            [],
            ['entrada'],
            ['entrada', 'saida'],
            ['entrada', 'saida_intervalo'],
            ['entrada', 'saida_intervalo', 'retorno_intervalo'],
            ['entrada', 'saida_intervalo', 'retorno_intervalo', 'saida'],
        ];
        if (!in_array($preenchidos, $validos, true)) {
            throw new RegraException('Preencha as marcações em ordem, sem pular (ou apenas entrada e saída).');
        }

        $resultado = [];
        $anterior = null;
        $primeira = null;
        foreach ($horarios as $campo => $hora) {
            if ($hora === '') {
                $resultado[$campo] = null;
                continue;
            }
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
                throw new RegraException('Horário inválido: use o formato HH:MM.');
            }
            $momento = new DateTimeImmutable("$data $hora:00");
            if ($anterior !== null && $momento <= $anterior) {
                $momento = $momento->modify('+1 day');
                if ($momento <= $anterior) {
                    throw new RegraException('Os horários precisam estar em ordem crescente.');
                }
            }
            $primeira = $primeira ?? $momento;
            if ($momento->getTimestamp() - $primeira->getTimestamp() > 16 * 3600) {
                throw new RegraException('O período não pode passar de 16 horas. Confira a ordem dos horários.');
            }
            if ($momento > $agora) {
                throw new RegraException('Não é possível lançar horários no futuro.');
            }
            $anterior = $momento;
            $resultado[$campo] = $momento->format('Y-m-d H:i:s');
        }

        return $resultado;
    }
}
