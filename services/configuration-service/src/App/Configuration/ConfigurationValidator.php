<?php
declare(strict_types=1);
namespace App\Configuration;
use App\Configuration\Domain\{ContactDetails, ShopIdentity, ThemePalette, ThemePreset};
final class ConfigurationValidator {
 public const DEFAULTS = '{"shopTitle":"Bro World","shopDescription":"Entdecke unseren Shop und erfahre mehr über unser Projekt.","facebookUrl":"","instagramUrl":"","phone":"","email":"","whatsappNumber":"","street":"","postalCode":"","city":"","country":"","openingHours":"","logo":"","favicon":"","signature":"","theme":"midnight","storefrontTheme":"marketplace","paymentMethods":[{"id":"visa","name":"Visa","logoUrl":"https://cdn.simpleicons.org/visa/1434CB"},{"id":"mastercard","name":"Mastercard","logoUrl":"https://cdn.simpleicons.org/mastercard/EB001B"},{"id":"paypal","name":"PayPal","logoUrl":"https://cdn.simpleicons.org/paypal/003087"},{"id":"americanexpress","name":"American Express","logoUrl":"https://cdn.simpleicons.org/americanexpress/006FCF"},{"id":"klarna","name":"Klarna","logoUrl":"https://cdn.simpleicons.org/klarna/FFB3C7"},{"id":"applepay","name":"Apple Pay","logoUrl":"https://cdn.simpleicons.org/applepay/000000"},{"id":"googlepay","name":"Google Pay","logoUrl":"https://cdn.simpleicons.org/googlepay/4285F4"}],"shippingCarriers":[{"id":"dhl","name":"DHL","logoUrl":"https://cdn.simpleicons.org/dhl/D40511"},{"id":"dpd","name":"DPD","logoUrl":"https://cdn.simpleicons.org/dpd/DC0032"},{"id":"ups","name":"UPS","logoUrl":"https://cdn.simpleicons.org/ups/351C15"},{"id":"fedex","name":"FedEx","logoUrl":"https://cdn.simpleicons.org/fedex/4D148C"}],"themes":{"midnight":{"primary":"#152235","secondary":"#344457","accent":"#3156d3"},"emerald":{"primary":"#064e3b","secondary":"#047857","accent":"#047857"},"graphite":{"primary":"#18181b","secondary":"#3f3f46","accent":"#52525b"},"royal":{"primary":"#172554","secondary":"#1d4ed8","accent":"#1d4ed8"},"bronze":{"primary":"#292524","secondary":"#57534e","accent":"#8a6333"}}}';
 public function validate(array $input):array{
  $defaults=json_decode(self::DEFAULTS,true,512,JSON_THROW_ON_ERROR);$out=[];
  foreach($defaults as $key=>$default){
   if($key==='storefrontTheme'||$key==='themes'||in_array($key,['paymentMethods','shippingCarriers'],true))continue;
   $value=$input[$key]??null;
   if(!is_string($value)||mb_strlen($value)>($key==='shopDescription'?2000:(in_array($key,['logo','favicon'],true)?2048:250)))throw new \InvalidArgumentException('Invalid '.$key);
   $out[$key]=trim($value);
  }
  $identity = new ShopIdentity($out['shopTitle'], $out['shopDescription'], $out['logo'], $out['favicon'], $out['signature']);
  $contact = new ContactDetails(
   $out['phone'], $out['email'], $out['whatsappNumber'], $out['street'], $out['postalCode'], $out['city'],
   $out['country'], $out['openingHours'], $out['facebookUrl'], $out['instagramUrl'],
  );
  $out = get_object_vars($identity) + get_object_vars($contact) + ['theme' => $out['theme']];
  $storefrontTheme = array_key_exists('storefrontTheme', $input) ? $input['storefrontTheme'] : 'marketplace';
  if (!in_array($storefrontTheme, ['marketplace', 'luxury', 'next'], true)) {
   throw new \InvalidArgumentException('Unknown storefront theme');
  }
  $out['storefrontTheme'] = $storefrontTheme;
  $out['storefrontTokens'] = \App\Configuration\Domain\StorefrontThemeTokens::normalize(array_key_exists('storefrontTokens', $input) ? $input['storefrontTokens'] : []);
  foreach(['paymentMethods','shippingCarriers'] as $key){
   $items=$input[$key]??$defaults[$key];
   if(!is_array($items)||count($items)>20)throw new \InvalidArgumentException('Invalid '.$key);
   $normalized=[];$seen=[];
   foreach($items as $item){
    if(!is_array($item))throw new \InvalidArgumentException('Invalid '.$key.' entry');
    $id=$item['id']??null;$name=$item['name']??null;$logoUrl=$item['logoUrl']??null;
    if(!is_string($id)||!preg_match('/^[a-z0-9-]{2,40}$/D',$id)||isset($seen[$id]))throw new \InvalidArgumentException('Invalid '.$key.' id');
    if(!is_string($name)||trim($name)===''||mb_strlen($name)>60)throw new \InvalidArgumentException('Invalid '.$key.' name');
    if(!is_string($logoUrl)||!preg_match('~^https://cdn\.simpleicons\.org/'.preg_quote($id,'~').'/[0-9a-fA-F]{6}$~D',$logoUrl))throw new \InvalidArgumentException('Invalid '.$key.' logo URL');
    $seen[$id]=true;$normalized[]=['id'=>$id,'name'=>trim($name),'logoUrl'=>$logoUrl];
   }
   $out[$key]=$normalized;
  }
  if (ThemePreset::tryFrom($out['theme']) === null) {
   throw new \InvalidArgumentException('Unknown theme');
  }
  foreach (ThemePreset::cases() as $preset) {
   $out['themes'][$preset->value] = get_object_vars(ThemePalette::fromArray($input['themes'][$preset->value] ?? null));
  }
  return $out;
 }
}
