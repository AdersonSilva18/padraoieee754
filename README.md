# Calculadora IEEE 754 — Ponto Flutuante (32 bits)

Implementação em PHP de uma calculadora que converte números decimais para o padrão IEEE 754 de precisão simples (32 bits), realiza operações aritméticas e analisa os erros de arredondamento. Desenvolvido como atividade da disciplina de Métodos Numéricos.

## Descrição

O projeto explora como os computadores armazenam números reais com uma quantidade limitada de bits, demonstrando na prática:

- Conversão decimal → binário → IEEE 754 (sinal, expoente, mantissa)
- Normalização e arredondamento (round to nearest, ties to even)
- Soma de dois números em ponto flutuante com análise de erros
- Cancelamento catastrófico
- Cálculo do épsilon da máquina

A conversão foi implementada manualmente, sem uso de bibliotecas prontas.

## Requisitos

- **PHP 8.0+** (testado com PHP 8.3)

## Como rodar

```bash
php calculadora_ieee754.php
```

A saída será exibida diretamente no terminal com os resultados das conversões, somas e análises de erro.

## Referências

- VIANA, G. V. R. *Padrão IEEE 754 para Aritmética Binária de Ponto Flutuante*. UECE.
- AQUINO, F. J. A. *Tópicos de Métodos Numéricos com Scilab*. PoD Editora, 2020.
- IEEE. *ANSI/IEEE Std 754-1985: Standard for Binary Floating-Point Arithmetic*. 1985.
