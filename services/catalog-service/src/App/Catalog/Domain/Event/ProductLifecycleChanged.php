<?php
declare(strict_types=1);
namespace App\Catalog\Domain\Event;
use Broadway\Serializer\Serializable;
final readonly class ProductLifecycleChanged implements Serializable {
 public function __construct(public string $id,public string $from,public string $to,public string $actor,public string $reason){}
 public function serialize():array{return ['id'=>$this->id,'from'=>$this->from,'to'=>$this->to,'actor'=>$this->actor,'reason'=>$this->reason];}
 public static function deserialize(array $data):self{return new self($data['id'],$data['from'],$data['to'],$data['actor'],$data['reason']);}
}
