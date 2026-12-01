<?php
declare(strict_types=1);
namespace App\User\Application;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\User\Domain\Profile;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
final readonly class GetProfileHandler implements QueryHandlerInterface
{
    public function __construct(private Connection $connection) {}
    public function __invoke(GetProfileQuery $query): array
    {
        $row=$this->connection->fetchAssociative('SELECT id, subject, email, display_name, version FROM user_profiles WHERE id=?',[Profile::idFor($query->issuer,$query->subject)]);
        if ($row===false) { throw new NotFoundHttpException('Profile not found.'); }
        $row['version']=(int)$row['version'];
        return $row;
    }
}
