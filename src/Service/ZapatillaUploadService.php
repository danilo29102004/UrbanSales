<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Fotos de las zapatillas. Son públicas, por eso van en public/uploads.
 */
class ZapatillaUploadService
{
    private const RUTA = '/uploads/zapatillas/';

    private string $uploadDir;

    public function __construct(string $projectDir, private ValidadorArchivos $validador)
    {
        $this->uploadDir = $projectDir.'/public'.self::RUTA;
    }

    /**
     * @return string la ruta que se guarda en la base de datos
     */
    public function uploadImage(UploadedFile $file): string
    {
        return self::RUTA.$this->validador->guardar($file, $this->uploadDir, ValidadorArchivos::IMAGENES, 'zapatilla_');
    }

    public function deleteImage(string $imagePath): void
    {
        // Solo borra dentro de su carpeta, sea cual sea la ruta guardada.
        $archivo = $this->uploadDir.basename($imagePath);
        if (str_starts_with($imagePath, self::RUTA) && is_file($archivo)) {
            unlink($archivo);
        }
    }
}
