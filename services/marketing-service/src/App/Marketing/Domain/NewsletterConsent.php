<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class NewsletterConsent
{
    public const VERSION='newsletter-v1';
    public static function email(mixed $value):string {
        if(!is_string($value)||strlen($value)>254||!filter_var(trim($value),FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Invalid email');
        return strtolower(trim($value));
    }
    public static function request(array $input):array {
        if(($input['consent']??null)!==true||($input['consent_version']??null)!==self::VERSION)throw new \InvalidArgumentException('Explicit newsletter consent required');
        $locale=$input['locale']??'en';
        if(!in_array($locale,['en','de','fr','ar'],true))throw new \InvalidArgumentException('Invalid locale');
        return ['email'=>self::email($input['email']??null),'locale'=>$locale];
    }
}
