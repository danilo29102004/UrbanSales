<?php

namespace App\Service;

use App\Exception\ReglaIncumplida;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Reglas comunes de los archivos que suben los usuarios.
 *
 * - El tipo se saca del CONTENIDO (getMimeType), no del nombre ni de lo que diga el navegador: ambos se pueden falsear.
 * - La extensión la ponemos nosotros a partir de una lista cerrada: nunca se guarda un .php ni un .html.
 * - El nombre es aleatorio: no se puede adivinar ni sobrescribir otro archivo.
 */
class ValidadorArchivos
{
    public const IMAGENES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    public const DOCUMENTOS = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    private const MAXIMO = 5 * 1024 * 1024;

    /**
     * @param array<string, string> $permitidos tipo de contenido => extensión
     */
    public function guardar(UploadedFile $archivo, string $carpeta, array $permitidos, string $prefijo): string
    {
        if (!$archivo->isValid()) {
            throw new ReglaIncumplida(match ($archivo->getError()) {
                \UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE => 'El archivo pesa demasiado: el máximo son 5 MB.',
                \UPLOAD_ERR_NO_FILE => 'Falta el archivo.',
                default => 'El archivo no ha llegado completo. Inténtalo otra vez.',
            });
        }
        if ($archivo->getSize() > self::MAXIMO) {
            throw new ReglaIncumplida('El archivo pesa demasiado: el máximo son 5 MB.');
        }

        $extension = $permitidos[$archivo->getMimeType()] ?? null;
        if ($extension === null || ($extension !== 'pdf' && @getimagesize($archivo->getPathname()) === false)) {
            throw new ReglaIncumplida('Ese tipo de archivo no se admite. Usa: '.strtoupper(implode(', ', $permitidos)).'.');
        }

        $nombre = $prefijo.bin2hex(random_bytes(16)).'.'.$extension;
        $archivo->move($carpeta, $nombre); // crea la carpeta si no existe

        return $nombre;
    }
}
