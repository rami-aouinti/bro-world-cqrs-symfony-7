<?php
declare(strict_types=1);
namespace App\Notification\Domain;
interface Notification {
 public function channel():string;
 /** @return array<string,string> */
 public function payload():array;
}
