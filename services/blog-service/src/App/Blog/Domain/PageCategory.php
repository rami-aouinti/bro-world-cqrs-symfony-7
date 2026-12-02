<?php
declare(strict_types=1);

namespace App\Blog\Domain;

enum PageCategory: string
{
    case Company = 'company';
    case Service = 'service';
    case Legal = 'legal';
}
