<?php

namespace IO\Tests\Feature;


use IO\DBModels\UserDataHash;
use IO\Services\UserDataHashService;
use IO\Tests\TestCase;
use Plenty\Modules\Plugin\DataBase\Contracts\DataBase;

class UserDataHashServiceFeatureTest extends TestCase
{
    /** @var UserDataHashService $hashService */
    private $hashService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hashService = pluginApp(UserDataHashService::class);
    }

    /** @test */
    public function should_create_user_data_hash()
    {
        $loginMail = $this->fake->email;
        $loginPassword = $this->fake->password;

        $contact = $this->createContact($loginMail, $loginPassword);
        $this->performLogin($loginMail, $loginPassword);

        $hashMail = $this->fake->email;
        $hashData = ["mail" => $hashMail];

        $hash = $this->hashService->create(
            $hashData,
            UserDataHash::TYPE_CHANGE_MAIL);

        $this->assertNotNull($hash);
        $this->assertEquals($hash->contactId, $contact->id);
        $this->assertNotNull($hash->hash);
        $this->assertEquals($hashData, $hash->data);
    }

    /** @test */
    public function should_find_a_user_data_hash()
    {
        $loginMail = $this->fake->email;
        $loginPassword = $this->fake->password;

        $this->createContact($loginMail, $loginPassword);
        $this->performLogin($loginMail, $loginPassword);

        $hashMail = $this->fake->email;
        $hashData = ["mail" => $hashMail];

        $hash = $this->hashService->create(
            $hashData,
            UserDataHash::TYPE_CHANGE_MAIL);

        $foundHash = $this->hashService->find($hash->hash);

        $this->assertNotNull($foundHash);
        $this->assertEquals($hash, $foundHash);
    }

    /** @test */
    public function should_find_hash_by_type()
    {
        $loginMail = $this->fake->email;
        $loginPassword = $this->fake->password;

        $this->createContact($loginMail, $loginPassword);
        $this->performLogin($loginMail, $loginPassword);

        $hashMail = $this->fake->email;
        $hashData = ["mail" => $hashMail];

        $hash = $this->hashService->create(
            $hashData,
            UserDataHash::TYPE_CHANGE_MAIL);

        $hashHash = $this->hashService->findHash(UserDataHash::TYPE_CHANGE_MAIL);

        $foundHash = $this->hashService->find($hashHash);

        $this->assertNotNull($foundHash);
        $this->assertEquals($hash, $foundHash);
    }

    /** @test */
    public function should_find_hash_without_expiry_date()
    {
        $this->loginNewContact();

        // ttl 0 creates an entry without expiry date
        $hash = $this->hashService->create(["mail" => $this->fake->email], UserDataHash::TYPE_CHANGE_MAIL, 0);

        $foundHash = $this->hashService->find($hash->hash);

        $this->assertNotNull($foundHash);
        $this->assertEquals($hash, $foundHash);
    }

    /** @test */
    public function should_not_find_hash_without_expiry_date_for_another_hash_value()
    {
        $this->loginNewContact();

        $this->hashService->create(["mail" => $this->fake->email], UserDataHash::TYPE_CHANGE_MAIL, 0);

        $this->assertNull($this->hashService->find('not-the-created-hash'));
    }

    /** @test */
    public function should_find_hash_by_type_without_expiry_date()
    {
        $this->loginNewContact();

        $hash = $this->hashService->create(["mail" => $this->fake->email], UserDataHash::TYPE_CHANGE_MAIL, 0);

        $this->assertEquals($hash->hash, $this->hashService->findHash(UserDataHash::TYPE_CHANGE_MAIL));
    }

    /** @test */
    public function should_not_find_hash_without_expiry_date_for_another_type()
    {
        $this->loginNewContact();

        $this->hashService->create(["mail" => $this->fake->email], UserDataHash::TYPE_CHANGE_MAIL, 0);

        $this->assertNull($this->hashService->findHash(UserDataHash::TYPE_RESET_PASSWORD));
    }

    /** @test */
    public function should_not_find_expired_hash()
    {
        $this->loginNewContact();

        $hash = $this->hashService->create(["mail" => $this->fake->email], UserDataHash::TYPE_CHANGE_MAIL);
        $this->expireHash($hash->hash);

        $this->assertNull($this->hashService->find($hash->hash));
    }

    /** @test */
    public function should_not_find_expired_hash_by_type()
    {
        $this->loginNewContact();

        $hash = $this->hashService->create(["mail" => $this->fake->email], UserDataHash::TYPE_CHANGE_MAIL);
        $this->expireHash($hash->hash);

        $this->assertNull($this->hashService->findHash(UserDataHash::TYPE_CHANGE_MAIL));
    }

    private function loginNewContact()
    {
        $loginMail = $this->fake->email;
        $loginPassword = $this->fake->password;

        $contact = $this->createContact($loginMail, $loginPassword);
        $this->performLogin($loginMail, $loginPassword);

        return $contact;
    }

    private function expireHash(string $hash): void
    {
        /** @var DataBase $dataBase */
        $dataBase = pluginApp(DataBase::class);

        $entries = $dataBase->query(UserDataHash::class)
            ->where('hash', '=', $hash)
            ->get();

        foreach ($entries as $entry) {
            $entry->expiresAt = date("Y-m-d H:i:s", time() - 3600);
            $dataBase->save($entry);
        }
    }
}
