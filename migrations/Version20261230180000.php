<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Administradores, un solo usuario por correo y desglose de gastos en los pedidos. No borra ningún dato.
 */
final class Version20261230180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'usuario.roles, correo único en minúsculas y gastos de gestión y envío del pedido';
    }

    public function preUp(Schema $schema): void
    {
        // Con cuentas repetidas no se puede poner el índice único. Mejor parar y decirlo que elegir cuál sobra.
        $repetidos = $this->connection->fetchFirstColumn('SELECT LOWER(TRIM(email)) FROM usuario GROUP BY LOWER(TRIM(email)) HAVING COUNT(*) > 1');
        $this->abortIf($repetidos !== [], 'Hay varias cuentas con el mismo correo. Cambia el de las que sobren y repite: '.implode(', ', $repetidos));
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE usuario ADD roles JSON DEFAULT '[]' NOT NULL");
        $this->addSql('ALTER TABLE usuario ALTER roles DROP DEFAULT');
        $this->addSql('UPDATE usuario SET email = LOWER(TRIM(email))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2265B05DE7927C74 ON usuario (email)');
        $this->addSql("ALTER TABLE pedido ADD gastos_gestion NUMERIC(10, 2) DEFAULT '0.00' NOT NULL");
        $this->addSql("ALTER TABLE pedido ADD gastos_envio NUMERIC(10, 2) DEFAULT '0.00' NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE pedido DROP gastos_gestion');
        $this->addSql('ALTER TABLE pedido DROP gastos_envio');
        $this->addSql('DROP INDEX UNIQ_2265B05DE7927C74');
        $this->addSql('ALTER TABLE usuario DROP roles');
    }
}
