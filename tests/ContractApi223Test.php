<?php

declare(strict_types=1);

namespace TillioCrm\Api\Tests;

use PHPUnit\Framework\TestCase;
use TillioCrm\Api\Dto\CustomFieldOptionInput;
use TillioCrm\Api\Dto\CustomFieldUpdateInput;
use TillioCrm\Api\Dto\CustomFieldUpdateResult;
use TillioCrm\Api\Dto\LeadProcessInput;
use TillioCrm\Api\Dto\PipelineFunnelInput;
use TillioCrm\Api\Dto\StatusChangeReasonInput;
use TillioCrm\Api\Dto\SystemUser;
use TillioCrm\Api\Dto\TicketProcessInput;
use TillioCrm\Api\Dto\UserInput;
use TillioCrm\Api\Dto\UserUpdateInput;
use TillioCrm\Api\Tests\Support\FakeClock;
use TillioCrm\Api\Tests\Support\MockTransport;
use TillioCrm\Api\TillioClient;

/**
 * Kontrakt API 2.21.2 - 2.23.0: nowe trasy (użytkownik po id i jego edycja,
 * etapy jednego lejka, zapis powodów wygranej/przegranej, odczyt szablonów
 * zadań), nowe pola odczytu (hurtownia CRM, isSystem, flagi lejka) i nowe
 * nazwy w zapisie (roleIds, returnPassword, isActive).
 */
final class ContractApi223Test extends TestCase
{
    private MockTransport $transport;

    protected function setUp(): void
    {
        $this->transport = new MockTransport();
    }

    private function client(): TillioClient
    {
        return new TillioClient([
            'apiKey' => 'Test:klucz',
            'tenantDomain' => 'firma.tillio.app',
            'tenantId' => 'firma-abc123',
            'rateLimits' => [],
            'transport' => $this->transport,
            'clock' => new FakeClock(),
        ]);
    }

    public function testUserGetAndUpdate(): void
    {
        $this->transport
            ->queueJson(200, '{"data":{"id":12,"firstName":"Jan","departmentId":3,"roleIds":[2,5]}}')
            ->queueJson(200, '{"data":{"id":12,"firstName":"Jan","departmentId":4,"roleIds":[5]},"info":{"updated":true,"warnings":{}}}');

        $user = $this->client()->users()->get(12);
        self::assertSame('GET', $this->transport->lastRequest()->method);
        self::assertSame('v2/users/12', $this->transport->lastRequest()->path);
        self::assertSame(3, $user->departmentId);
        self::assertSame([2, 5], $user->roleIds);

        $result = $this->client()->users()->update(12, new UserUpdateInput(departmentId: 4, roleIds: [5], lastName: ''));
        $request = $this->transport->lastRequest();
        self::assertSame('PUT', $request->method);
        self::assertSame('v2/users/12', $request->path);
        // `''` czyści nazwisko - musi dojechać w body, pomijamy tylko null.
        self::assertSame(['lastName' => '', 'departmentId' => 4, 'roleIds' => [5]], $request->body);
        self::assertSame(12, $result->id);
        self::assertSame([5], SystemUser::fromArray($result->data)->roleIds);
    }

    public function testSystemUserFromOlderApiHasEmptyRolesAndNoDepartment(): void
    {
        $user = SystemUser::fromArray(['id' => 1, 'firstName' => 'Jan']);

        self::assertNull($user->departmentId);
        self::assertSame([], $user->roleIds);
    }

    public function testUserCreateWithRoleIdsAndReturnPassword(): void
    {
        self::assertSame(
            ['firstName' => 'Jan', 'email' => 'jan@firma.pl', 'userStatusId' => 1, 'roleIds' => [2], 'returnPassword' => true],
            (new UserInput(firstName: 'Jan', email: 'jan@firma.pl', userStatusId: 1, roleIds: [2], returnPassword: true))->toArray(),
        );

        // API 2.23.0 bez returnPassword nie zwraca hasła - DTO daje null, nie wyjątek.
        $this->transport->queueJson(201, '{"data":{"id":12,"firstName":"Jan","roleIds":[2]},"info":{"created":true,"ids":{"userId":12},"warnings":{}}}');
        $created = $this->client()->users()->create(new UserInput(firstName: 'Jan', email: 'jan@firma.pl', userStatusId: 1, roleIds: [2]));

        self::assertNull($created->temporaryPassword);
        self::assertSame([2], $created->user->roleIds);
    }

    public function testFunnelStagesAndFunnelFlags(): void
    {
        $this->transport
            ->queueJson(200, '{"data":[{"id":5,"name":"Kontakt","color":"#2196f3","probability":20,"order":1},{"id":6,"name":"Oferta","order":2}]}')
            ->queueJson(200, '{"data":[{"id":1,"name":"Sprzedaż","isActive":true,"requireChangeReason":true,"automaticAmountUpdate":false,"stages":[]}]}');

        $stages = $this->client()->dictionaries()->pipelineFunnelStages(1);
        self::assertSame('v2/pipeline/funnels/1/stages', $this->transport->lastRequest()->path);
        self::assertSame([5, 6], array_map(static fn ($s) => $s->id, $stages));
        self::assertSame(20, $stages[0]->probability);

        $funnel = $this->client()->dictionaries()->pipelineFunnels()[0];
        self::assertTrue($funnel->requireChangeReason);
        self::assertFalse($funnel->automaticAmountUpdate);
    }

    public function testStatusChangeReasonCreateAndUpdate(): void
    {
        $this->transport
            ->queueJson(201, '{"data":{"id":9,"name":"Brak budżetu","pipelineStatusId":2,"pipelineFunnelId":1,"active":true,"noteRequired":false,"isDefault":false}}')
            ->queueJson(200, '{"data":{"id":9,"name":"Brak budżetu","pipelineStatusId":2,"pipelineFunnelId":1,"active":false,"noteRequired":false,"isDefault":false}}');

        $reason = $this->client()->dictionaries()->createPipelineStatusChangeReason(new StatusChangeReasonInput(
            name: 'Brak budżetu',
            pipelineStatusId: StatusChangeReasonInput::STATUS_LOST,
            pipelineFunnelId: 1,
        ));
        self::assertSame('POST', $this->transport->lastRequest()->method);
        self::assertSame('v2/pipeline/status-change-reasons', $this->transport->lastRequest()->path);
        self::assertSame(['name' => 'Brak budżetu', 'pipelineStatusId' => 2, 'pipelineFunnelId' => 1], $this->transport->lastRequest()->body);
        self::assertSame(9, $reason->id);

        $updated = $this->client()->dictionaries()->updatePipelineStatusChangeReason(9, new StatusChangeReasonInput(active: false));
        self::assertSame('PUT', $this->transport->lastRequest()->method);
        self::assertSame('v2/pipeline/status-change-reasons/9', $this->transport->lastRequest()->path);
        self::assertSame(['active' => false], $this->transport->lastRequest()->body);
        self::assertFalse($updated->active);
    }

    public function testTaskTemplatesRead(): void
    {
        $this->transport
            ->queueJson(200, '{"data":[{"id":3,"name":"Onboarding","active":true,"assignedUserIds":[7],"tagIds":[]}]}')
            ->queueJson(200, '{"data":{"id":3,"name":"Onboarding","active":false,"assignedUserIds":[],"tagIds":[32]}}');

        $templates = $this->client()->tasks()->templates();
        self::assertSame('GET', $this->transport->lastRequest()->method);
        self::assertSame('v2/task/templates', $this->transport->lastRequest()->path);
        self::assertSame('Onboarding', $templates[0]->name);

        $template = $this->client()->tasks()->getTemplate(3);
        self::assertSame('v2/task/templates/3', $this->transport->lastRequest()->path);
        self::assertFalse($template->active);
        self::assertSame([32], $template->tagIds);
    }

    public function testProcessInputsSendIsActiveAndKeepDeprecatedActive(): void
    {
        self::assertSame(['name' => 'Sprzedaż', 'isActive' => false], (new PipelineFunnelInput(name: 'Sprzedaż', isActive: false))->toArray());
        self::assertSame(['isActive' => true], (new TicketProcessInput(isActive: true))->toArray());
        self::assertSame(['isActive' => true], (new LeadProcessInput(isActive: true))->toArray());
        // Stara nazwa nadal działa (API do 3.0.0, także instancje < 2.23.0).
        self::assertSame(['active' => false], (new LeadProcessInput(active: false))->toArray());
    }

    public function testCustomFieldRenameOfFieldAndOption(): void
    {
        $input = new CustomFieldUpdateInput(
            options: ['Nowa', new CustomFieldOptionInput(name: 'Meta Lead Ads', value: 2)],
            name: 'Źródło leada',
        );
        self::assertSame(
            ['options' => ['Nowa', ['value' => 2, 'name' => 'Meta Lead Ads']], 'name' => 'Źródło leada'],
            $input->toArray(),
        );
        // Dopisanie opcji bez `value` - kształt sprzed 2.23.0 bez zmian.
        self::assertSame(['name' => 'Facebook', 'color' => '#1877f2'], (new CustomFieldOptionInput('Facebook', '#1877f2'))->toArray());

        $result = CustomFieldUpdateResult::fromArray(['key' => 'cf_1', 'name' => 'Źródło leada']);
        self::assertSame('Źródło leada', $result->name);
    }

    public function testDictionaryIsSystemAndCalendarWarnings(): void
    {
        $this->transport
            ->queueJson(200, '{"data":[{"id":1,"name":"Aktywny","isSystem":true},{"id":401,"name":"VIP","isSystem":false}]}')
            ->queueJson(201, '{"data":{"id":"abc-uid","title":"Spotkanie"},"info":{"created":true,"warnings":{"sendNotifications":{"code":"calendar.notificationsNotSent","message":"..."}}}}');

        $statuses = $this->client()->dictionaries()->contractorStatuses();
        self::assertTrue($statuses[0]->isSystem);
        self::assertFalse($statuses[1]->isSystem);

        $event = $this->client()->calendars()->createEvent(7, ['title' => 'Spotkanie', 'startAt' => '2026-11-20T10:00:00+01:00', 'endAt' => '2026-11-20T11:00:00+01:00', 'sendNotifications' => true]);
        self::assertSame('abc-uid', $event->id);
        self::assertSame('calendar.notificationsNotSent', $event->warnings['sendNotifications']['code'] ?? null);
    }

    public function testGeneratedDataFieldsOnReadDtos(): void
    {
        $this->transport
            ->queueJson(200, '{"data":{"id":42,"name":"ACME","customField":{},"address":[],"lastInteractionAt":"2026-11-10T09:00:00+01:00","contactsCount":3,"lastOpportunityCloseDate":"2026-10-31"}}')
            ->queueJson(200, '{"data":{"id":8,"name":"Wdrożenie","lastActivityAt":"2026-11-11T12:00:00+01:00","tasksCount":4,"servicesTotal":"1200.00","meetingNotesCount":1}}')
            ->queueJson(200, '{"data":{"id":5,"firstName":"Anna","lastOutgoingEmailAt":"2026-11-09T08:00:00+01:00","opportunitiesCount":2}}');

        $contractor = $this->client()->contractors()->get(42);
        self::assertSame('2026-11-10T09:00:00+01:00', $contractor->lastInteractionAt);
        self::assertSame(3, $contractor->contactsCount);
        self::assertSame('2026-10-31', $contractor->lastOpportunityCloseDate);
        // Pole hurtowni, którego API nie zwróciło (brak wiersza albo starsza instancja) = null.
        self::assertNull($contractor->ordersCount);

        $item = $this->client()->pipelineItems()->get(8);
        self::assertSame('2026-11-11T12:00:00+01:00', $item->lastActivityAt);
        self::assertSame(4, $item->tasksCount);
        self::assertSame('1200.00', $item->servicesTotal);
        self::assertSame(1, $item->meetingNotesCount);

        $contact = $this->client()->contacts()->get(5);
        self::assertSame('2026-11-09T08:00:00+01:00', $contact->lastOutgoingEmailAt);
        self::assertSame(2, $contact->opportunitiesCount);
    }
}
