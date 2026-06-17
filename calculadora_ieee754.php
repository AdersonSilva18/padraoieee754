<?php
/**
 * Calculadora IEEE 754 - Precisão Simples (32 bits)
 * Implementação manual sem uso de bibliotecas prontas
 * 
 * Disciplina: Métodos Numéricos
 * Objetivo: Explorar a representação de números em ponto flutuante
 */

// ============================================================
// FUNÇÕES DE CONVERSÃO
// ============================================================

/**
 * Converte um número decimal para representação IEEE 754 (32 bits)
 * Retorna array com sinal, expoente, mantissa e valor binário completo
 */
function decimalParaIEEE754($numero) {
    // Determinar o sinal
    $sinal = ($numero < 0) ? 1 : 0;
    $numero = abs($numero);

    // Caso especial: zero
    if ($numero == 0.0) {
        return [
            'sinal' => 0,
            'expoente_bin' => '00000000',
            'mantissa_bin' => '00000000000000000000000',
            'binario_completo' => '0 00000000 00000000000000000000000',
            'valor_recuperado' => 0.0
        ];
    }

    // Separar parte inteira e fracionária
    $parteInteira = floor($numero);
    $parteFracionaria = $numero - $parteInteira;

    // Converter parte inteira para binário
    $binInteiro = '';
    if ($parteInteira == 0) {
        $binInteiro = '0';
    } else {
        $temp = $parteInteira;
        while ($temp > 0) {
            $binInteiro = ($temp % 2) . $binInteiro;
            $temp = intdiv($temp, 2);
        }
    }

    // Converter parte fracionária para binário (até 150 bits para precisão)
    $binFracao = '';
    $tempFrac = $parteFracionaria;
    $maxBits = 150;
    for ($i = 0; $i < $maxBits && $tempFrac > 0; $i++) {
        $tempFrac *= 2;
        if ($tempFrac >= 1) {
            $binFracao .= '1';
            $tempFrac -= 1;
        } else {
            $binFracao .= '0';
        }
    }

    // Formar o número binário completo: parteInteira.parteFracionária
    $binCompleto = $binInteiro . '.' . $binFracao;

    // Normalizar: encontrar a posição do primeiro '1'
    // Formato: 1.xxxxx * 2^expoente
    if ($parteInteira > 0) {
        // O primeiro 1 está na parte inteira
        $expoente = strlen($binInteiro) - 1;
        // Mantissa = restante da parte inteira + parte fracionária
        $mantissaBits = substr($binInteiro, 1) . $binFracao;
    } else {
        // O primeiro 1 está na parte fracionária
        $expoente = 0;
        for ($i = 0; $i < strlen($binFracao); $i++) {
            if ($binFracao[$i] == '1') {
                $expoente = -($i + 1);
                // Mantissa = bits após o primeiro 1
                $mantissaBits = substr($binFracao, $i + 1);
                break;
            }
        }
    }

    // Expoente com viés (bias = 127)
    $expComVies = $expoente + 127;
    $expBinario = str_pad(decbin($expComVies), 8, '0', STR_PAD_LEFT);

    // Mantissa: pegar os 23 primeiros bits (o bit '1' inicial é oculto/implícito)
    // Aplicar arredondamento IEEE 754 (round to nearest, ties to even)
    $mantissaBits = str_pad($mantissaBits, 25, '0'); // pegar bits extras para arredondamento
    $mantissa23 = substr($mantissaBits, 0, 23);
    
    // Verificar o 24o bit (guard bit) para arredondamento
    if (strlen($mantissaBits) > 23 && $mantissaBits[23] == '1') {
        // Verificar se há bits restantes (sticky bits)
        $restante = substr($mantissaBits, 24);
        $temStickyBit = (strpos($restante, '1') !== false);
        
        if ($temStickyBit) {
            // Arredondar para cima
            $mantissa23 = arredondarMantissa($mantissa23);
        } else {
            // Empate: arredondar para par (último bit = 0)
            if ($mantissa23[22] == '1') {
                $mantissa23 = arredondarMantissa($mantissa23);
            }
        }
    }

    // Montar representação completa
    $binarioCompleto = $sinal . ' ' . $expBinario . ' ' . $mantissa23;

    // Recuperar valor decimal a partir da representação IEEE 754
    $valorRecuperado = recuperarDecimal($sinal, $expBinario, $mantissa23);

    return [
        'sinal' => $sinal,
        'expoente_decimal' => $expoente,
        'expoente_com_vies' => $expComVies,
        'expoente_bin' => $expBinario,
        'mantissa_bin' => $mantissa23,
        'binario_completo' => $binarioCompleto,
        'bin_inteiro' => $binInteiro,
        'bin_fracao' => $binFracao,
        'normalizado' => "1." . $mantissa23,
        'valor_recuperado' => $valorRecuperado
    ];
}

/**
 * Arredonda a mantissa (soma 1 ao último bit)
 */
function arredondarMantissa($mantissa) {
    // Converter mantissa para array, somar 1 no último bit
    $carry = 1;
    $resultado = str_split($mantissa);
    for ($i = 22; $i >= 0; $i--) {
        $soma = intval($resultado[$i]) + $carry;
        $resultado[$i] = strval($soma % 2);
        $carry = intdiv($soma, 2);
    }
    return implode('', $resultado);
}

/**
 * Recupera o valor decimal a partir dos campos IEEE 754
 */
function recuperarDecimal($sinal, $expBin, $mantissa) {
    $exp = bindec($expBin) - 127;
    
    // Calcular o valor da mantissa: 1 + soma dos bits fracionários
    $valorMantissa = 1.0;
    for ($i = 0; $i < 23; $i++) {
        if ($mantissa[$i] == '1') {
            $valorMantissa += pow(2, -($i + 1));
        }
    }

    $valor = $valorMantissa * pow(2, $exp);
    return ($sinal == 1) ? -$valor : $valor;
}

/**
 * Realiza a soma de dois números usando representação IEEE 754
 * Simula o processo interno de soma em ponto flutuante
 */
function somaIEEE754($a, $b) {
    // Converter ambos para IEEE 754
    $ieeeA = decimalParaIEEE754($a);
    $ieeeB = decimalParaIEEE754($b);

    // Recuperar valores representáveis (após arredondamento IEEE 754)
    $valorA = $ieeeA['valor_recuperado'];
    $valorB = $ieeeB['valor_recuperado'];

    // A soma é feita com os valores que a máquina realmente armazena
    $resultadoIEEE = $valorA + $valorB;

    // Converter resultado para IEEE 754
    $ieeeResultado = decimalParaIEEE754($resultadoIEEE);

    return [
        'ieee_a' => $ieeeA,
        'ieee_b' => $ieeeB,
        'resultado_ieee' => $ieeeResultado,
        'resultado_decimal' => $resultadoIEEE,
        'resultado_linguagem' => $a + $b
    ];
}

// ============================================================
// PROGRAMA PRINCIPAL
// ============================================================

echo "=============================================================\n";
echo "   CALCULADORA IEEE 754 - PRECISÃO SIMPLES (32 bits)\n";
echo "   Implementação em PHP - Sem bibliotecas prontas\n";
echo "=============================================================\n\n";

// ---------------------------------------------------------------
// PARTE 1: Conversão de três números decimais
// ---------------------------------------------------------------
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo " PARTE 1 - CONVERSÃO E VALIDAÇÃO IEEE 754\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$numeros = [13.25, -7.75, 0.1];

foreach ($numeros as $num) {
    echo "─────────────────────────────────────────────────────────────\n";
    echo " Número: $num\n";
    echo "─────────────────────────────────────────────────────────────\n";
    
    $ieee = decimalParaIEEE754($num);
    
    echo " Passo 1 - Conversão para binário:\n";
    echo "   Parte inteira em binário:     " . $ieee['bin_inteiro'] . "\n";
    echo "   Parte fracionária em binário: " . $ieee['bin_fracao'] . "\n\n";
    
    echo " Passo 2 - Normalização (forma 1.xxxx × 2^e):\n";
    echo "   Forma normalizada: " . $ieee['normalizado'] . " × 2^" . $ieee['expoente_decimal'] . "\n\n";
    
    echo " Passo 3 - Codificação IEEE 754:\n";
    echo "   Sinal:     " . $ieee['sinal'] . " (" . ($ieee['sinal'] == 0 ? "positivo" : "negativo") . ")\n";
    echo "   Expoente:  " . $ieee['expoente_bin'] . " (decimal: " . $ieee['expoente_com_vies'] . " = " . $ieee['expoente_decimal'] . " + 127)\n";
    echo "   Mantissa:  " . $ieee['mantissa_bin'] . "\n\n";
    
    echo " Representação completa (32 bits):\n";
    echo "   " . $ieee['binario_completo'] . "\n\n";
    
    echo " Passo 4 - Verificação:\n";
    echo "   Valor recuperado: " . sprintf("%.10f", $ieee['valor_recuperado']) . "\n";
    echo "   Valor original:   " . sprintf("%.10f", $num) . "\n";
    $erro = abs($num - $ieee['valor_recuperado']);
    echo "   Erro:             " . sprintf("%.2e", $erro) . "\n";
    
    // Comparação com pack/unpack do PHP (validação)
    $packed = pack('f', $num);
    $hex = bin2hex(strrev($packed));
    $binPHP = str_pad(base_convert($hex, 16, 2), 32, '0', STR_PAD_LEFT);
    $binPHPFormatado = substr($binPHP, 0, 1) . ' ' . substr($binPHP, 1, 8) . ' ' . substr($binPHP, 9, 23);
    echo "   Validação (PHP):   " . $binPHPFormatado . "\n";
    
    $confere = ($ieee['binario_completo'] === $binPHPFormatado) ? "✓ CONFERE" : "✗ DIFERENTE";
    echo "   Status:            " . $confere . "\n\n";
}

// ---------------------------------------------------------------
// PARTE 2: Calculadora IEEE 754 - Soma com análise de erros
// ---------------------------------------------------------------
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo " PARTE 2 - CALCULADORA IEEE 754 (SOMA)\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Números de entrada
$a = 0.1;
$b = 0.2;

echo "─────────────────────────────────────────────────────────────\n";
echo " Entrada: a = $a, b = $b\n";
echo "─────────────────────────────────────────────────────────────\n\n";

$resultado = somaIEEE754($a, $b);

echo " Representação IEEE 754 de a = $a:\n";
echo "   Binário: " . $resultado['ieee_a']['binario_completo'] . "\n";
echo "   Valor armazenado: " . sprintf("%.20f", $resultado['ieee_a']['valor_recuperado']) . "\n\n";

echo " Representação IEEE 754 de b = $b:\n";
echo "   Binário: " . $resultado['ieee_b']['binario_completo'] . "\n";
echo "   Valor armazenado: " . sprintf("%.20f", $resultado['ieee_b']['valor_recuperado']) . "\n\n";

echo " Resultado da soma (a + b):\n";
echo "   Resultado IEEE 754:     " . sprintf("%.20f", $resultado['resultado_decimal']) . "\n";
echo "   Resultado da linguagem: " . sprintf("%.20f", $resultado['resultado_linguagem']) . "\n";
echo "   Valor esperado (exato): 0.30000000000000000000\n\n";

echo " Representação IEEE 754 do resultado:\n";
echo "   Binário: " . $resultado['resultado_ieee']['binario_completo'] . "\n\n";

// Análise de erro
$erroAbsoluto = abs($resultado['resultado_linguagem'] - 0.3);
$erroRelativo = $erroAbsoluto / 0.3;
echo " Análise de Erros:\n";
echo "   Erro absoluto:  " . sprintf("%.2e", $erroAbsoluto) . "\n";
echo "   Erro relativo:  " . sprintf("%.2e", $erroRelativo) . "\n\n";

// ---------------------------------------------------------------
// Segundo par de números
// ---------------------------------------------------------------
echo "─────────────────────────────────────────────────────────────\n";
$a2 = 1000000.0;
$b2 = 0.0001;
echo " Entrada: a = $a2, b = $b2\n";
echo "─────────────────────────────────────────────────────────────\n\n";

$resultado2 = somaIEEE754($a2, $b2);

echo " Representação IEEE 754 de a = $a2:\n";
echo "   Binário: " . $resultado2['ieee_a']['binario_completo'] . "\n";
echo "   Valor armazenado: " . sprintf("%.10f", $resultado2['ieee_a']['valor_recuperado']) . "\n\n";

echo " Representação IEEE 754 de b = $b2:\n";
echo "   Binário: " . $resultado2['ieee_b']['binario_completo'] . "\n";
echo "   Valor armazenado: " . sprintf("%.20f", $resultado2['ieee_b']['valor_recuperado']) . "\n\n";

echo " Resultado da soma (a + b):\n";
echo "   Resultado IEEE 754:     " . sprintf("%.10f", $resultado2['resultado_decimal']) . "\n";
echo "   Resultado da linguagem: " . sprintf("%.10f", $resultado2['resultado_linguagem']) . "\n";
echo "   Valor esperado (exato): " . sprintf("%.10f", 1000000.0001) . "\n\n";

$erroAbs2 = abs($resultado2['resultado_linguagem'] - 1000000.0001);
$erroRel2 = $erroAbs2 / 1000000.0001;
echo " Análise de Erros:\n";
echo "   Erro absoluto:  " . sprintf("%.2e", $erroAbs2) . "\n";
echo "   Erro relativo:  " . sprintf("%.2e", $erroRel2) . "\n\n";

// ---------------------------------------------------------------
// PARTE 3: Demonstração do cancelamento catastrófico
// ---------------------------------------------------------------
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo " PARTE 3 - CANCELAMENTO CATASTRÓFICO\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo " Demonstração: (1 + 1e-8) - 1\n";
echo " Valor exato esperado: 1.0e-8\n\n";

$x = 1.0 + 1e-8;
$resultado_cancel = $x - 1.0;
echo "   Resultado obtido:  " . sprintf("%.15e", $resultado_cancel) . "\n";
echo "   Valor exato:       " . sprintf("%.15e", 1e-8) . "\n";
$erroCancel = abs($resultado_cancel - 1e-8) / 1e-8;
echo "   Erro relativo:     " . sprintf("%.2e", $erroCancel) . "\n\n";

echo " Demonstração: soma repetida de 0.1 (dez vezes)\n";
$soma = 0.0;
for ($i = 0; $i < 10; $i++) {
    $soma += 0.1;
}
echo "   0.1 somado 10 vezes = " . sprintf("%.20f", $soma) . "\n";
echo "   Valor esperado       = 1.00000000000000000000\n";
echo "   Diferença            = " . sprintf("%.2e", abs($soma - 1.0)) . "\n\n";

// ---------------------------------------------------------------
// PARTE 4: Épsilon da máquina
// ---------------------------------------------------------------
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo " PARTE 4 - ÉPSILON DA MÁQUINA\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$eps = 1.0;
while ((1.0 + $eps) != 1.0) {
    $eps = $eps / 2.0;
}
$eps = $eps * 2; // último valor onde (1+eps) != 1

echo " Épsilon da máquina (PHP, precisão dupla): " . sprintf("%.2e", $eps) . "\n";
echo " Isso significa que o menor valor que somado a 1 produz\n";
echo " um resultado diferente de 1 é aproximadamente " . sprintf("%.2e", $eps) . "\n\n";

// ---------------------------------------------------------------
// RESUMO FINAL
// ---------------------------------------------------------------
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo " RESUMO E CONCLUSÕES\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo " 1. Números como 0.1 e 0.2 NÃO possuem representação exata\n";
echo "    em binário (assim como 1/3 não tem representação exata\n";
echo "    em decimal). Isso causa erros de arredondamento.\n\n";

echo " 2. A soma 0.1 + 0.2 != 0.3 é o exemplo clássico deste\n";
echo "    fenômeno. O erro é pequeno mas existe.\n\n";

echo " 3. O cancelamento catastrófico ocorre quando subtraímos\n";
echo "    números muito próximos, perdendo dígitos significativos.\n\n";

echo " 4. O erro de arredondamento é inevitável em aritmética de\n";
echo "    ponto flutuante com precisão finita (32 ou 64 bits).\n\n";

echo "=============================================================\n";
echo "                    FIM DA EXECUÇÃO\n";
echo "=============================================================\n";
?>
