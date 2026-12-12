<?php

declare(strict_types=1);

namespace common\services;

use common\components\ReferenceGenerator;
use common\exceptions\ServiceException;
use common\exceptions\ValidationException;
use common\models\Customer;
use common\models\CustomerAddress;
use common\models\CustomerContact;
use Yii;
use yii\db\Transaction;

/**
 * Customer aggregate operations (customer + addresses + contacts).
 */
class CustomerService
{
    public function create(array $data, array $addresses = [], array $contacts = []): Customer
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $customer = new Customer();
            $customer->load($data, '');
            $customer->customer_code = $customer->customer_code ?: ReferenceGenerator::customerCode();

            if (!$customer->validate()) {
                throw ValidationException::fromModel($customer);
            }
            $customer->save(false);

            $this->syncAddresses($customer, $addresses, $transaction);
            $this->syncContacts($customer, $contacts, $transaction);

            (new AuditLogService())->log('customer.create', 'customer', (int) $customer->id, null, $customer->getAttributes());

            $transaction->commit();
            return $customer;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function update(Customer $customer, array $data, array $addresses = [], array $contacts = []): Customer
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $old = $customer->getOldAttributes();
            $customer->load($data, '');
            $customer->customer_code = $customer->customer_code ?: ReferenceGenerator::customerCode();

            if (!$customer->validate()) {
                throw ValidationException::fromModel($customer);
            }
            $customer->save(false);

            $this->syncAddresses($customer, $addresses, $transaction);
            $this->syncContacts($customer, $contacts, $transaction);

            (new AuditLogService())->log('customer.update', 'customer', (int) $customer->id, $old, $customer->getAttributes());

            $transaction->commit();
            return $customer;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function softDelete(Customer $customer): void
    {
        $hasOrders = $customer->getOrders()->exists();
        if ($hasOrders) {
            throw new ServiceException('This customer has orders and cannot be deleted. Keep the record for historical accuracy.');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $customer->softDelete();
            (new AuditLogService())->log('customer.delete', 'customer', (int) $customer->id, null, ['deleted_at' => $customer->deleted_at]);
            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function addAddress(Customer $customer, array $data): CustomerAddress
    {
        $address = new CustomerAddress();
        $address->load($data, '');
        $address->customer_id = (int) $customer->id;

        if (!$address->validate()) {
            throw ValidationException::fromModel($address);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            if ($address->is_default) {
                CustomerAddress::updateAll(['is_default' => 0], ['customer_id' => $customer->id]);
            }
            if (!CustomerAddress::find()->andWhere(['customer_id' => $customer->id])->exists()) {
                $address->is_default = 1;
            }
            $address->save(false);
            (new AuditLogService())->log('customer.address.create', 'customer_address', (int) $address->id, null, $address->getAttributes());
            $transaction->commit();
            return $address;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function updateAddress(CustomerAddress $address, array $data): CustomerAddress
    {
        $address->load($data, '');
        if (!$address->validate()) {
            throw ValidationException::fromModel($address);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            if ($address->is_default) {
                CustomerAddress::updateAll(['is_default' => 0], ['customer_id' => $address->customer_id]);
            }
            $address->save(false);
            (new AuditLogService())->log('customer.address.update', 'customer_address', (int) $address->id, null, $address->getAttributes());
            $transaction->commit();
            return $address;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function deleteAddress(CustomerAddress $address): void
    {
        $customerId = (int) $address->customer_id;
        $wasDefault = (int) $address->is_default === 1;
        $address->delete();

        if ($wasDefault) {
            $next = CustomerAddress::find()->andWhere(['customer_id' => $customerId])->orderBy(['id' => SORT_ASC])->one();
            if ($next !== null) {
                $next->is_default = 1;
                $next->save(false, ['is_default']);
            }
        }

        (new AuditLogService())->log('customer.address.delete', 'customer_address', (int) $address->id);
    }

    public function addContact(Customer $customer, array $data): CustomerContact
    {
        $contact = new CustomerContact();
        $contact->load($data, '');
        $contact->customer_id = (int) $customer->id;

        if (!$contact->validate()) {
            throw ValidationException::fromModel($contact);
        }
        $contact->save(false);
        (new AuditLogService())->log('customer.contact.create', 'customer_contact', (int) $contact->id, null, $contact->getAttributes());
        return $contact;
    }

    public function updateContact(CustomerContact $contact, array $data): CustomerContact
    {
        $contact->load($data, '');
        if (!$contact->validate()) {
            throw ValidationException::fromModel($contact);
        }
        $contact->save(false);
        (new AuditLogService())->log('customer.contact.update', 'customer_contact', (int) $contact->id, null, $contact->getAttributes());
        return $contact;
    }

    public function deleteContact(CustomerContact $contact): void
    {
        $contact->delete();
        (new AuditLogService())->log('customer.contact.delete', 'customer_contact', (int) $contact->id);
    }

    /**
     * Replace the customer's addresses from an indexed form payload.
     */
    private function syncAddresses(Customer $customer, array $addresses, Transaction $transaction): void
    {
        $keptIds = [];
        foreach ($addresses as $row) {
            if (empty($row['address']) && empty($row['full_address'])) {
                continue;
            }
            $id = !empty($row['id']) ? (int) $row['id'] : null;
            $address = $id ? CustomerAddress::findOne(['id' => $id, 'customer_id' => $customer->id]) : new CustomerAddress();
            if ($address === null) {
                continue;
            }
            $address->customer_id = (int) $customer->id;
            $address->label = $row['label'] ?? 'Address';
            $address->address = $row['address'] ?? $row['full_address'];
            $address->latitude = $row['latitude'] ?? null;
            $address->longitude = $row['longitude'] ?? null;
            $address->is_default = !empty($row['is_default']) ? 1 : 0;
            if (!$address->validate()) {
                throw ValidationException::fromModel($address);
            }
            $address->save(false);
            $keptIds[] = (int) $address->id;
        }

        if ($keptIds !== []) {
            CustomerAddress::deleteAll(['and', ['customer_id' => $customer->id], ['not in', 'id', $keptIds]]);
        }
    }

    private function syncContacts(Customer $customer, array $contacts, Transaction $transaction): void
    {
        $keptIds = [];
        foreach ($contacts as $row) {
            if (empty($row['contact_name'])) {
                continue;
            }
            $id = !empty($row['id']) ? (int) $row['id'] : null;
            $contact = $id ? CustomerContact::findOne(['id' => $id, 'customer_id' => $customer->id]) : new CustomerContact();
            if ($contact === null) {
                continue;
            }
            $contact->customer_id = (int) $customer->id;
            $contact->contact_name = $row['contact_name'];
            $contact->phone = $row['phone'] ?? null;
            $contact->relationship = $row['relationship'] ?? null;
            if (!$contact->validate()) {
                throw ValidationException::fromModel($contact);
            }
            $contact->save(false);
            $keptIds[] = (int) $contact->id;
        }

        if ($keptIds !== []) {
            CustomerContact::deleteAll(['and', ['customer_id' => $customer->id], ['not in', 'id', $keptIds]]);
        }
    }
}
