<?php
declare(strict_types=1);

namespace app\model;

/**
 * Table `clients` : clients du magasin (étape 6 du suivi).
 */
class Client
{
    public const NAME_MIN = 2;
    public const NAME_MAX = 120;
    public const ADDRESS_MAX = 255;

    public ?int $id = null;
    public string $name = '';
    public string $email = '';
    public ?string $phone = null;
    public ?string $address = null;
    public ?string $createdAt = null;
    public ?string $updatedAt = null;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id = isset($row['id']) ? (int) $row['id'] : null;
        $c->name = (string) ($row['name'] ?? '');
        $c->email = (string) ($row['email'] ?? '');
        $c->phone = $row['phone'] ?? null;
        $c->address = $row['address'] ?? null;
        $c->createdAt = $row['created_at'] ?? null;
        $c->updatedAt = $row['updated_at'] ?? null;
        return $c;
    }

    /** Remplit un client depuis des données de formulaire (valeurs brutes, à valider ensuite). */
    public static function fromInput(array $input): self
    {
        $c = new self();
        $c->name = trim((string) ($input['name'] ?? ''));
        $c->email = strtolower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $address = trim((string) ($input['address'] ?? ''));
        $c->phone = $phone !== '' ? $phone : null;
        $c->address = $address !== '' ? $address : null;
        return $c;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}