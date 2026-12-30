<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Documentos de identidad de los vendedores. Son datos personales: se guardan FUERA de public/,
 * así que no tienen dirección web. Solo los sirve AdminVendedorController, que exige ROLE_ADMIN.
 */
class DocumentoVendedorService
{
    private string $carpeta;

    public function __construct(private string $projectDir, private ValidadorArchivos $validador)
    {
        $this->carpeta = $projectDir.'/privado/documentos';
    }

    public function guardar(UploadedFile $archivo): string
    {
        return $this->validador->guardar($archivo, $this->carpeta, ValidadorArchivos::DOCUMENTOS, 'vendedor_');
    }

    public function borrar(string $guardado): void
    {
        if (is_file($archivo = $this->carpeta.'/'.basename($guardado))) {
            unlink($archivo);
        }
    }

    /**
     * Ruta en disco del documento, o null si no está. Busca también en la carpeta antigua,
     * para que las solicitudes anteriores a este cambio se sigan pudiendo revisar.
     */
    public function localizar(string $guardado): ?string
    {
        $nombre = basename($guardado);
        foreach ([$this->carpeta, $this->projectDir.'/public/uploads/documentos'] as $carpeta) {
            if ($nombre !== '' && is_file($carpeta.'/'.$nombre)) {
                return $carpeta.'/'.$nombre;
            }
        }

        return null;
    }
}
