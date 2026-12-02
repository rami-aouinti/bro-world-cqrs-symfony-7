<?php
declare(strict_types=1);
namespace App\Recommendation\Domain;
use Broadway\EventSourcing\EventSourcedAggregateRoot;
use Ramsey\Uuid\Uuid;
final class Probe extends EventSourcedAggregateRoot {
 private string $id;
 public static function record(string $id):self{
  if(!Uuid::isValid($id))throw new \InvalidArgumentException('UUID required');
  $self=new self();$self->apply(new ProbeRecorded($id));return $self;
 }
 protected function applyProbeRecorded(ProbeRecorded $event):void{$this->id=$event->id;}
 public function getAggregateRootId():string{return $this->id;}
}
