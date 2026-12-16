<?php
// ------------------------------------------------------------------
// Validação dos dados da reserva (usada ao criar e ao editar)
// Retorna [dadosLimpos, listaDeErros]
// ------------------------------------------------------------------
function validarReserva(array $post, ?string $dataOriginal = null): array
{
    $dados = [
        'reservista' => trim((string) ($post['reservista'] ?? '')),
        'telefone' => trim((string) ($post['telefone'] ?? '')),
        'data_reserva' => trim((string) ($post['data_reserva'] ?? '')),
        'horario' => trim((string) ($post['horario'] ?? '')),
        'quantidade_pessoas' => filter_var($post['quantidade_pessoas'] ?? null, FILTER_VALIDATE_INT),
        'observacao' => trim((string) ($post['observacao'] ?? '')),
    ];
    $erros = [];

    // nome
    if ($dados['reservista'] === '') {
        $erros[] = 'Informe o nome do cliente.';
    } elseif (mb_strlen($dados['reservista']) > 100) {
        $erros[] = 'O nome pode ter no máximo 100 caracteres.';
    }

    // telefone: 10 ou 11 números (fixo ou celular com DDD)
    $digitos = telefoneDigitos($dados['telefone']);
    if (strlen($digitos) < 10 || strlen($digitos) > 11) {
        $erros[] = 'Informe o WhatsApp com DDD, ex.: (11) 98412-3310.';
    } else {
        $dados['telefone'] = formatarTelefone($digitos); // salva sempre no mesmo formato
    }

    // data real no formato do input date
    $data = DateTime::createFromFormat('!Y-m-d', $dados['data_reserva']);
    if (!$data || $data->format('Y-m-d') !== $dados['data_reserva']) {
        $erros[] = 'Data inválida.';
    } elseif ($dados['data_reserva'] < hoje() && $dados['data_reserva'] !== $dataOriginal) {
        // não deixa marcar no passado (mas permite editar uma reserva antiga sem mudar a data)
        $erros[] = 'A data da reserva não pode estar no passado.';
    }

    // horário HH:MM (alguns navegadores enviam HH:MM:SS)
    $dados['horario'] = substr($dados['horario'], 0, 5);
    $hora = DateTime::createFromFormat('H:i', $dados['horario']);
    if (!$hora || $hora->format('H:i') !== $dados['horario']) {
        $erros[] = 'Horário inválido.';
    }

    // pessoas
    if ($dados['quantidade_pessoas'] === false || $dados['quantidade_pessoas'] < 1 || $dados['quantidade_pessoas'] > 200) {
        $erros[] = 'A quantidade de pessoas deve ser entre 1 e 200.';
    }

    if (mb_strlen($dados['observacao']) > 255) {
        $erros[] = 'A observação pode ter no máximo 255 caracteres.';
    }

    return [$dados, $erros];
}
