# Lead9Connect

Laravel-пакет для виклику команд API Lead9.

## Встановлення та налаштування

```bash
composer require chupacabramiamor/lead9connect
php artisan vendor:publish --tag=config
```

Публікація створює `config/lead9connect.php` з параметрами `endpoint` та `apikey`. Їхні значення беруться зі змінних оточення `LEAD9_PROJECT_ENDPOINT` і `LEAD9_PROJECT_APIKEY`.

## Створення команди

Команда успадковується від `AbstractCommand` і реалізує `payload()`. Назва команди API автоматично формується з короткої назви класу: наприклад, `Register` стане `register`.

```php
<?php

namespace App\Integrations\Lead9Connect\Commands;

use Chupacabramiamor\Lead9Connect\AbstractCommand;

final class Register extends AbstractCommand
{
    public function __construct(
        private string $msisdn,
    ) {}

    public function payload(): array
    {
        return [
            'msisdn' => $this->msisdn,
        ];
    }
}
```

За замовчуванням запит надсилається методом `POST`, а клас відповіді — `BaseResponse`. За потреби команду можна налаштувати власними реалізаціями `getMethod()` і `getResponseClass()`.

## Виклик команди

Отримайте `Client` через Laravel-контейнер і передайте йому екземпляр команди:

```php
use App\Integrations\Lead9Connect\Commands\Register;
use Chupacabramiamor\Lead9Connect\Client;

$response = app(Client::class)->call(new Register('+380501234567'));

$success = $response->get('success');
$contents = $response->contents();
```

`BaseResponse::get($key, $default)` читає значення за ключем із підтримкою крапкової нотації. `contents()` повертає всі дані відповіді.

Команду також можна викликати статично, додавши трейт `ExecutesCommand`. Аргументи масиву `$params` передаються конструктору команди в тому ж порядку:

```php
use Chupacabramiamor\Lead9Connect\Concerns\ExecutesCommand;

final class Register extends AbstractCommand
{
    use ExecutesCommand;

    // payload() та конструктор як у прикладі вище
}

$response = Register::call(['+380501234567']);
```

## Кешування

Команда може реалізувати `UseCache`. Відповідь зберігається у кеші Laravel за ключем і TTL, які повертають відповідні методи:

```php
use Chupacabramiamor\Lead9Connect\Contracts\UseCache;

final class Gifts extends AbstractCommand implements UseCache
{
    public function payload(): array
    {
        return [];
    }

    public function getCacheKey(): string
    {
        return 'gifts';
    }

    public function getCacheTtl(): ?int
    {
        return 28 * 24 * 60 * 60;
    }
}
```

Щоб примусово оновити кеш і виконати новий запит, передайте `true` другим аргументом `Client::call()` або другим аргументом статичного `call()`:

```php
$response = app(Client::class)->call(new Gifts(), forceCacheRefresh: true);
// або
$response = Gifts::call([], true);
```

## Відповідь та помилки

Успішна відповідь API повертається як `BaseResponse`. Якщо тіло відповіді порожнє або поле `success` не є істинним, пакет кидає `Exceptions\OperationException`. Ідентифікатор запиту можна отримати через `getRequestId()`.

Команда може змінити клас обгортки відповіді:

```php
public function getResponseClass(): string
{
    return MyResponse::class;
}
```

`UsePointer` і `ReplaceResponseData` залишилися в пакеті для сумісності зі старим API; поточний `Client` ці інтерфейси не обробляє. Обробляйте потрібну структуру відповіді через власний клас відповіді або після виклику.
