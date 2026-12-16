<?php
// ------------------------------------------------------------------
// Comanda: leitura dos dados, montagem e impressão na térmica (ESC/POS)
// Usado por public/comanda.php e public/impressora.php
// ------------------------------------------------------------------
require_once RAIZ . '/vendor/autoload.php';

use Mike42\Escpos\EscposImage;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\Printer;

function buscarEmpresa(PDO $pdo): array
{
    $linha = $pdo->query("SELECT nome_empresa, telefone, logo_caminho FROM configuracoes WHERE id = 1")->fetch();
    return $linha ?: ['nome_empresa' => 'Zan Sushi', 'telefone' => '', 'logo_caminho' => null];
}

function buscarImpressora(PDO $pdo): array
{
    $linha = $pdo->query("SELECT ip, porta FROM config_impressora WHERE id = 1")->fetch();
    return $linha ?: ['ip' => '', 'porta' => 9100];
}

function buscarReserva(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT r.*, c.data_hora_checkin
           FROM reservas r
           LEFT JOIN checkin c ON c.reserva_id = r.id
          WHERE r.id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// uma única fonte de dados: o preview na tela e a impressão usam esta função
function montarComanda(array $empresa, ?array $reserva): array
{
    return [
        'empresa' => $empresa['nome_empresa'] ?: 'Zan Sushi',
        'telefone' => $empresa['telefone'],
        'logo' => $empresa['logo_caminho'],
        'codigo' => $reserva ? codigoReserva((int) $reserva['id']) : 'ZN-0000',
        'cliente' => $reserva['reservista'] ?? 'CLIENTE TESTE',
        'telefone_cliente' => formatarTelefone($reserva['telefone'] ?? ''),
        'data' => $reserva ? dataBr($reserva['data_reserva']) : date('d/m/Y'),
        'horario' => $reserva ? horaCurta($reserva['horario']) : '--:--',
        'pessoas' => $reserva['quantidade_pessoas'] ?? 0,
        'observacao' => $reserva['observacao'] ?? '',
        'impresso' => date('d/m/Y H:i'),
    ];
}

// a térmica não tem acentos na tabela padrão: troca "Ç" por "C" etc.
function textoTermica(string $texto): string
{
    $convertido = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
    return $convertido === false ? $texto : $convertido;
}

// envia a comanda para a impressora de rede (porta 9100)
function imprimirComanda(array $impressora, array $comanda): void
{
    if (empty($impressora['ip'])) {
        throw new Exception('Configure o IP da impressora antes de imprimir.');
    }

    $connector = new NetworkPrintConnector($impressora['ip'], (int) $impressora['porta'], 3);
    $p = new Printer($connector);
    $t = 'textoTermica';
    $logo = RAIZ . '/public/' . $comanda['logo'];

    try {
        $p->setJustification(Printer::JUSTIFY_CENTER);

        if (!empty($comanda['logo']) && is_file($logo)) {
            $p->bitImage(EscposImage::load($logo, false));
            $p->feed();
        }

        $p->setEmphasis(true);
        $p->text($t($comanda['empresa']) . "\n");
        $p->setEmphasis(false);
        $p->text("Comanda de reserva\n");
        if ($comanda['telefone'] !== '') {
            $p->text("Tel: " . $t($comanda['telefone']) . "\n");
        }
        $p->feed();

        $p->text("RESERVADO PARA\n");
        $p->setEmphasis(true);
        $p->setTextSize(2, 2);
        $p->text($t($comanda['cliente']) . "\n");
        $p->setTextSize(1, 1);
        $p->setEmphasis(false);
        $p->text(str_repeat('-', 42) . "\n");

        $p->setJustification(Printer::JUSTIFY_LEFT);
        $p->text(str_pad('RESERVA', 14) . $comanda['codigo'] . "\n");
        $p->text(str_pad('DATA', 14) . $comanda['data'] . "\n");
        $p->text(str_pad('HORARIO', 14) . $comanda['horario'] . "\n");
        $p->text(str_pad('PESSOAS', 14) . $comanda['pessoas'] . "\n");
        $p->text(str_pad('TELEFONE', 14) . $comanda['telefone_cliente'] . "\n");
        if ($comanda['observacao'] !== '') {
            $p->text("OBS: " . $t($comanda['observacao']) . "\n");
        }
        $p->text(str_repeat('-', 42) . "\n");

        $p->setJustification(Printer::JUSTIFY_CENTER);
        $p->text("Seja bem-vindo ao " . $t($comanda['empresa']) . "!\n");
        $p->text("Impresso em " . $comanda['impresso'] . "\n");

        $p->feed(3);
        $p->cut();
    } finally {
        $p->close();
    }
}
