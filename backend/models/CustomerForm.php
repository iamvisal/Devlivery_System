<?php

declare(strict_types=1);

namespace backend\models;

use common\models\Customer;
use common\services\CustomerService;
use yii\base\Model;

/**
 * Customer aggregate form: customer details plus nested addresses/contacts.
 */
class CustomerForm extends Model
{
    public ?int $id = null;
    public string $customer_code = '';
    public string $customer_name = '';
    public string $phone = '';
    public string $email = '';
    public string $notes = '';

    /** @var array<int, array<string, mixed>> */
    public array $addresses = [];
    /** @var array<int, array<string, mixed>> */
    public array $contacts = [];

    public bool $isNew = true;

    public function rules(): array
    {
        return [
            [['customer_name'], 'required'],
            [['customer_name'], 'string', 'max' => 150],
            [['customer_code'], 'string', 'max' => 30],
            [['phone'], 'string', 'max' => 30],
            [['email'], 'email'],
            [['email'], 'string', 'max' => 255],
            [['notes'], 'string'],
            [['addresses', 'contacts'], 'safe'],
            [['addresses'], 'validateAddresses'],
            [['contacts'], 'validateContacts'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'customer_code' => 'Customer code (leave blank to auto-generate)',
            'customer_name' => 'Customer name',
            'phone' => 'Phone',
            'email' => 'Email',
            'notes' => 'Notes',
        ];
    }

    public function validateAddresses(string $attribute): void
    {
        foreach ($this->addresses as $index => $row) {
            if (trim((string) ($row['address'] ?? '')) === '') {
                continue;
            }
            if (trim((string) ($row['label'] ?? '')) === '') {
                $this->addError("addresses[{$index}][label]", 'Address label is required.');
            }
        }
    }

    public function validateContacts(string $attribute): void
    {
        foreach ($this->contacts as $index => $row) {
            if (trim((string) ($row['contact_name'] ?? '')) === '') {
                continue;
            }
            if (!empty($row['phone']) && !preg_match('/^[0-9+()\-\s]{5,30}$/', (string) $row['phone'])) {
                $this->addError("contacts[{$index}][phone]", 'Enter a valid phone number.');
            }
        }
    }

    public function initFromCustomer(Customer $customer): void
    {
        $this->id = (int) $customer->id;
        $this->isNew = false;
        $this->customer_code = $customer->customer_code;
        $this->customer_name = $customer->customer_name;
        $this->phone = (string) $customer->phone;
        $this->email = (string) $customer->email;
        $this->notes = (string) $customer->notes;

        $this->addresses = [];
        foreach ($customer->addresses as $address) {
            $this->addresses[] = [
                'id' => (int) $address->id,
                'label' => $address->label,
                'address' => $address->address,
                'latitude' => (string) $address->latitude,
                'longitude' => (string) $address->longitude,
                'is_default' => (int) $address->is_default,
            ];
        }
        if ($this->addresses === []) {
            $this->addresses[] = ['id' => '', 'label' => 'Main', 'address' => '', 'latitude' => '', 'longitude' => '', 'is_default' => 1];
        }

        $this->contacts = [];
        foreach ($customer->contacts as $contact) {
            $this->contacts[] = [
                'id' => (int) $contact->id,
                'contact_name' => $contact->contact_name,
                'phone' => (string) $contact->phone,
                'relationship' => (string) $contact->relationship,
            ];
        }
    }

    public function save(): Customer
    {
        $data = [
            'customer_code' => $this->customer_code,
            'customer_name' => $this->customer_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'notes' => $this->notes,
        ];

        $service = new CustomerService();
        if ($this->isNew) {
            return $service->create($data, $this->addresses, $this->contacts);
        }

        $customer = Customer::findOne((int) $this->id);
        if ($customer === null) {
            throw new \yii\web\NotFoundHttpException('Customer not found.');
        }
        return $service->update($customer, $data, $this->addresses, $this->contacts);
    }
}
