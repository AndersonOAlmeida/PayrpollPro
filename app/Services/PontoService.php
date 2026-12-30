<?php

namespace App\Services;

use App\Core\Database;
use App\Models\RegistroPonto;
use App\Models\Usuario;
use App\Repositories\PontoRepository;
use App\Repositories\UsuarioRepository;
use DateTimeImmutable;

class PontoService
{
    /** Um registro aberto há menos que isso continua valendo (turno que vira a noite). */
    private const TURNO_MAXIMO = 16 * 3600;

    private $db;
    private $pontos;
    private $usuarios;
    private $intervaloMinimo;

    public function __construct(Database $db, PontoRepository $pontos, UsuarioRepository $usuarios, int $intervaloMinimo)
    {
        $this->db = $db;
        $this->pontos = $pontos;
        $this->usuarios = $usuarios;
        $this->intervaloMinimo = $intervaloMinimo;
    }

    /** Registro em que a próxima marcação vai entrar (pode ainda não existir no banco). */
    public function atual(int $usuarioId, DateTimeImmutable $agora): RegistroPonto
    {
        $ultimo = $this->pontos->ultimo($usuarioId);
        if ($ultimo && !$ultimo->completo() && $ultimo->entrada !== null
            && $agora->getTimestamp() - (new DateTimeImmutable($ultimo->entrada))->getTimestamp() < self::TURNO_MAXIMO) {
            return $ultimo;
        }
        $hoje = $agora->format('Y-m-d');

        return $this->pontos->doDia($usuarioId, $hoje)
            ?? RegistroPonto::deLinha(['usuario_id' => $usuarioId, 'data' => $hoje]);
    }

    /**
     * @param string $esperada marcação que o usuário viu no botão: impede que um
     *                         clique duplo grave a etapa seguinte.
     */
    public function registrar(Usuario $usuario, string $esperada, DateTimeImmutable $agora): string
    {
        return $this->db->transacao(function () use ($usuario, $esperada, $agora) {
            $this->usuarios->bloquear($usuario->id);
            $registro = $this->atual($usuario->id, $agora);
            $proxima = $registro->proximaMarcacao();

            if ($proxima === null) {
                throw new RegraException('A jornada de hoje já está completa.');
            }
            if ($proxima !== $esperada) {
                throw new RegraException('Essa marcação já foi registrada. Confira os horários abaixo.');
            }
            $anterior = $registro->ultimaMarcacao();
            if ($anterior !== null
                && $agora->getTimestamp() - (new DateTimeImmutable($anterior))->getTimestamp() < $this->intervaloMinimo) {
                throw new RegraException('Aguarde um instante antes de registrar a próxima marcação.');
            }

            $registro->$proxima = $agora->format('Y-m-d H:i:s');
            $this->pontos->salvar($registro);

            return RegistroPonto::MARCACOES[$proxima] . ' registrada às ' . $agora->format('H:i') . '.';
        });
    }

    public function ajustar(Usuario $alvo, Usuario $autor, string $data, array $horarios, string $motivo, DateTimeImmutable $agora): void
    {
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
        if (!$dia || $dia->format('Y-m-d') !== $data || $dia > $agora) {
            throw new RegraException('Data inválida para ajuste.');
        }
        if (mb_strlen($motivo) < 5) {
            throw new RegraException('Descreva o motivo do ajuste (mínimo de 5 caracteres).');
        }
        if ($alvo->id === $autor->id) {
            throw new RegraException('Você não pode ajustar o próprio ponto. Peça a outra pessoa do RH.');
        }
        $novo = AjustePonto::montar($data, $horarios, $agora);

        $this->db->transacao(function () use ($alvo, $autor, $data, $novo, $motivo) {
            $this->usuarios->bloquear($alvo->id);
            $atual = $this->pontos->doDia($alvo->id, $data);
            $antes = $atual ? array_intersect_key(get_object_vars($atual), RegistroPonto::MARCACOES) : null;

            if ($novo['entrada'] === null) {
                $this->pontos->excluir($alvo->id, $data);
                $depois = null;
            } else {
                $this->pontos->salvar(RegistroPonto::deLinha(['usuario_id' => $alvo->id, 'data' => $data] + $novo));
                $depois = $novo;
            }
            $this->pontos->auditar($alvo->id, $data, $autor->id, $antes, $depois, $motivo);
        });
    }
}
