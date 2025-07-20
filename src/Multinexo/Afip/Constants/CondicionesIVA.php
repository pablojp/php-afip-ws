<?php

namespace Multinexo\Afip\Constants;

/**
 * Clase de constantes para las condiciones de IVA del receptor
 */
class CondicionesIVA
{
    // Constantes para los IDs de las condiciones de IVA
    public const RESPONSABLE_INSCRIPTO = 1;
    public const RESPONSABLE_MONOTRIBUTO = 6;
    public const MONOTRIBUTISTA_SOCIAL = 13;
    public const MONOTRIBUTO_INDEPENDIENTE = 16;
    public const SUJETO_EXENTO = 4;
    public const CONSUMIDOR_FINAL = 5;
    public const NO_CATEGORIZADO = 7;
    public const PROVEEDOR_EXTERIOR = 8;
    public const CLIENTE_EXTERIOR = 9;
    public const IVA_LIBERADO = 10;
    public const IVA_NO_ALCANZADO = 15;
    
    /**
     * Obtiene todas las condiciones de IVA con su información completa
     * 
     * @return array
     */
    public static function todas(): array
    {
        return [
            [
                'Id' => self::RESPONSABLE_INSCRIPTO,
                'Desc' => 'IVA Responsable Inscripto',
                'Cmp_Clase' => 'A/M/C'
            ],
            [
                'Id' => self::RESPONSABLE_MONOTRIBUTO,
                'Desc' => 'Responsable Monotributo',
                'Cmp_Clase' => 'A/M/C'
            ],
            [
                'Id' => self::MONOTRIBUTISTA_SOCIAL,
                'Desc' => 'Monotributista Social',
                'Cmp_Clase' => 'A/M/C'
            ],
            [
                'Id' => self::MONOTRIBUTO_INDEPENDIENTE,
                'Desc' => 'Monotributo Trabajador Independiente Promovido',
                'Cmp_Clase' => 'A/M/C'
            ],
            [
                'Id' => self::SUJETO_EXENTO,
                'Desc' => 'IVA Sujeto Exento',
                'Cmp_Clase' => 'B/C'
            ],
            [
                'Id' => self::CONSUMIDOR_FINAL,
                'Desc' => 'Consumidor Final',
                'Cmp_Clase' => 'B/C'
            ],
            [
                'Id' => self::NO_CATEGORIZADO,
                'Desc' => 'Sujeto No Categorizado',
                'Cmp_Clase' => 'B/C'
            ],
            [
                'Id' => self::PROVEEDOR_EXTERIOR,
                'Desc' => 'Proveedor del Exterior',
                'Cmp_Clase' => 'B/C'
            ],
            [
                'Id' => self::CLIENTE_EXTERIOR,
                'Desc' => 'Cliente del Exterior',
                'Cmp_Clase' => 'B/C'
            ],
            [
                'Id' => self::IVA_LIBERADO,
                'Desc' => 'IVA Liberado – Ley N° 19.640',
                'Cmp_Clase' => 'B/C'
            ],
            [
                'Id' => self::IVA_NO_ALCANZADO,
                'Desc' => 'IVA No Alcanzado',
                'Cmp_Clase' => 'B/C'
            ]
        ];
    }
    
    /**
     * Obtiene los IDs de todas las condiciones de IVA
     * 
     * @return array
     */
    public static function ids(): array
    {
        return array_column(self::todas(), 'Id');
    }
    
    /**
     * Obtiene las etiquetas de las condiciones de IVA
     * 
     * @return array
     */
    public static function etiquetas(): array
    {
        $etiquetas = [];
        foreach (self::todas() as $condicion) {
            $etiquetas[$condicion['Id']] = $condicion['Desc'];
        }
        return $etiquetas;
    }
    
    /**
     * Obtiene la etiqueta de una condición de IVA
     * 
     * @param int $codigo
     * @return string
     */
    public static function obtenerEtiqueta(int $codigo): string
    {
        $etiquetas = self::etiquetas();
        return $etiquetas[$codigo] ?? 'Desconocido';
    }
    
    /**
     * Verifica si un ID de condición de IVA es válido
     * 
     * @param int $codigo
     * @return bool
     */
    public static function esValido(int $codigo): bool
    {
        return in_array($codigo, self::ids());
    }
}
