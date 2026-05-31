<?php

namespace Unit;

use OCA\Appointments\Db\MailTemplate;
use OCA\Appointments\Db\MailTemplateMapper;
use OCA\Appointments\Db\TemplateAssignmentMapper;
use OCA\Appointments\Service\PlaceholderResolver;
use OCA\Appointments\Service\TemplateRenderService;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;

class TemplateRenderServiceTest extends TestCase
{
    private $mapper;
    private $assignmentMapper;
    private $urlGenerator;
    private TemplateRenderService $service;

    protected function setUp(): void
    {
        $this->mapper = $this->createMock(MailTemplateMapper::class);
        $this->assignmentMapper = $this->createMock(TemplateAssignmentMapper::class);
        $this->urlGenerator = $this->createMock(IURLGenerator::class);
        $this->urlGenerator->method('linkToRouteAbsolute')->willReturn('http://host/pending');

        $this->service = new TemplateRenderService(
            $this->mapper,
            $this->assignmentMapper,
            new PlaceholderResolver(),
            $this->urlGenerator
        );
    }

    private function makeTemplate(string $subject, string $body): MailTemplate
    {
        $t = new MailTemplate();
        $t->setSubject($subject);
        $t->setBody($body);
        return $t;
    }

    public function testRenderUsesPageAssignedTemplate()
    {
        $this->assignmentMapper->method('resolveTemplateId')
            ->with('u1', 'p0', 'reject')->willReturn(5);
        $this->mapper->method('findByIdAndUser')
            ->with(5, 'u1')->willReturn($this->makeTemplate('Hi {{name}}', 'Body'));

        $out = $this->service->render('u1', 'reject', ['name' => 'Bob'], 'p0');
        $this->assertSame('Hi Bob', $out['subject']);
        $this->assertSame('Body', $out['body']);
    }

    public function testRenderFallsBackToFirstUserTemplateWhenNoAssignment()
    {
        $this->mapper->method('findByUserAndType')
            ->with('u1', 'reject')->willReturn([$this->makeTemplate('Library subj', 'Library body')]);

        // pageId empty → assignment lookup skipped
        $out = $this->service->render('u1', 'reject', [], '');
        $this->assertSame('Library subj', $out['subject']);
    }

    public function testRenderFallsBackToSystemDefaultWhenNoTemplates()
    {
        $this->mapper->method('findByUserAndType')->willReturn([]);

        $out = $this->service->render('u1', 'reject', [], '');
        // matches TemplateRenderService::DEFAULTS['reject']
        $this->assertStringContainsString('could not be accepted', $out['subject']);
    }

    public function testRenderFallsBackWhenAssignedTemplateWasDeleted()
    {
        $this->assignmentMapper->method('resolveTemplateId')->willReturn(99);
        $this->mapper->method('findByIdAndUser')
            ->willThrowException(new DoesNotExistException('gone'));
        $this->mapper->method('findByUserAndType')
            ->willReturn([$this->makeTemplate('Fallback subj', 'b')]);

        $out = $this->service->render('u1', 'final_confirm', [], 'p0');
        $this->assertSame('Fallback subj', $out['subject']);
    }

    public function testBuildDataMergesExtraAndStandardKeys()
    {
        $data = $this->service->buildData(
            'Alice', 'a@example.com', '2026-06-01', '10:00', 'Consultation', 'Org',
            ['approve_url' => 'http://host/approve/T']
        );
        $this->assertSame('Alice', $data['name']);
        $this->assertSame('Org', $data['org_name']);
        $this->assertSame('http://host/approve/T', $data['approve_url']);
        $this->assertSame('http://host/pending', $data['pending_url']);
    }
}
