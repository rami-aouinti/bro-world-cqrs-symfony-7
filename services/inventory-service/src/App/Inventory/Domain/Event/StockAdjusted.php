<?php
declare(strict_types=1);
namespace App\Inventory\Domain\Event;
use Broadway\Serializer\Serializable;
final readonly class StockAdjusted implements Serializable
{
    public function __construct(public string $id,public int $delta,public string $requestId){}
    public function serialize():array{return ['id'=>$this->id,'delta'=>$this->delta,'requestId'=>$this->requestId];}
    public static function deserialize(array $data):self{return new self($data['id'],$data['delta'],$data['requestId']);}
}
