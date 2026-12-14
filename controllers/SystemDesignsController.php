<?php

declare(strict_types=1);

namespace Osmium\Services\SystemDesigns\Controllers;

use Osmium\Core\Library\MailerFactory;
use Osmium\Core\Library\OsmiumPDO;
use Osmium\Core\Library\ReplyToMailer;
use Osmium\Modules\Admin\Core\AdminController;
use Osmium\Services\SystemDesigns\Models\LiveSession;
use Osmium\Services\SystemDesigns\Models\LiveSessionMail;
use Osmium\Services\SystemDesigns\Models\SavedDesign;

/**
 * System designs admin: the designs customers have sent from the site's planner. Each can be deleted and restored.
 *
 * Routes:
 *   - index()  → /admin/system-designs/
 *   - action() → /admin/system-designs/action/   (AJAX: start or end a live session, email the customer its link)
 */
class SystemDesignsController extends AdminController
{
    public function index(): void
    {
        $designs = new SavedDesign($this->database());
        $isReady = $designs->isReady();

        $this->data['admin']['lists'] = require __DIR__ . '/../lists/system-designs.php';
        $this->data['admin']['isReady'] = $isReady;
        $this->data['admin']['systemDesigns'] = $isReady ? $designs->listAll() : [];
        $this->data['admin']['deletedDesigns'] = $isReady ? $designs->listDeleted() : [];
        $this->data['admin']['isAdmin'] = $this->isAdmin();

        $live = new LiveSession($this->database());
        $liveReady = $live->isReady();
        $this->data['admin']['liveReady'] = $liveReady;
        $this->data['admin']['liveSessions'] = $liveReady ? $live->listOpen() : [];

        $this->setView('system-designs/index.phtml');
    }

    public function action(): void
    {
        \header('Content-Type: application/json');

        $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
        if (!$isPost) $this->admin->jsonError('Method not allowed');

        $input = $this->admin->auth->getJsonInput();
        $csrfValid = $this->admin->auth->validateCsrfJson($input);
        if (!$csrfValid) $this->admin->jsonError('Invalid request token. Please refresh and try again.');

        $live = new LiveSession($this->database());
        $action = $input['action'] ?? '';
        $designId = (int) ($input['id'] ?? 0);
        if ($action === 'delete' || $action === 'restore' || $action === 'permanently_delete') $this->changeDesign($live, $action, $designId);
        if (!$live->isReady()) $this->admin->jsonError('This site has no live sessions table.');

        if ($action === 'start') {
            $session = $live->createFromDesign((int) ($input['designId'] ?? 0));
            if ($session === null) $this->admin->jsonError('That design was not found.');
            $this->admin->jsonSuccess(['success' => true, 'viewerToken' => $session['viewerToken'], 'editorToken' => $session['editorToken']]);
        }
        if ($action === 'email' && (int) ($input['id'] ?? 0) > 0) $this->emailCustomerLink($live, (int) $input['id']);
        if ($action === 'end' && (int) ($input['id'] ?? 0) > 0) {
            $live->end((int) $input['id']);
            $this->admin->jsonSuccess(['success' => true]);
        }

        $this->admin->jsonError('Unknown action');
    }

    /** Delete, restore or permanently delete a design. Answers JSON and stops. */
    private function changeDesign(LiveSession $live, string $action, int $id): void
    {
        $designs = new SavedDesign($this->database());
        $design = $designs->getById($id);
        if ($design === null) $this->admin->jsonError('That design was not found.');
        $isDeleted = $design['deleted_at'] !== null;
        $liveReady = $live->isReady();

        if ($action === 'delete') {
            if ($isDeleted) $this->admin->jsonError('That design is already deleted.');
            $designs->softDelete($id);
            if ($liveReady) $live->endForDesign($id); // nobody can keep working on, or watching, a deleted design
        } elseif ($action === 'restore') {
            if (!$isDeleted) $this->admin->jsonError('That design is not deleted.');
            $designs->restore($id);
        } else {
            if (!$this->isAdmin()) $this->admin->jsonError('Permission denied');
            if (!$isDeleted) $this->admin->jsonError('Only a deleted design can be permanently deleted.');
            if ($liveReady) $live->removeForDesign($id);
            $designs->permanentlyDelete($id);
        }
        $this->admin->jsonSuccess(['success' => true]);
    }

    /** Emails the customer the link to watch their design. Answers JSON and stops. */
    private function emailCustomerLink(LiveSession $live, int $id): void
    {
        $customer = $live->customerLink($id);
        if ($customer === null || $customer['email'] === '') $this->admin->jsonError('This session has no customer email.');

        $config = $this->osmium->config;
        $link = \rtrim((string) $config->site->FQDN, '/') . '/system-builder/?watch=' . $customer['viewerToken'];
        $mail = LiveSessionMail::build(customerName: $customer['name'], link: $link, siteName: (string) $config->site->name);
        $subject = $mail['subject'];
        $html = $mail['html'];

        $companyEmail = (string) (($this->osmium->company()['email'] ?? '') ?: ($config->company->email ?? ''));
        $mailer = MailerFactory::make($config);
        $recipients = [['name' => $customer['name'], 'email' => $customer['email']]];
        $result = $mailer instanceof ReplyToMailer
            ? $mailer->send($recipients, $subject, $html, null, $companyEmail ?: null)
            : $mailer->send($recipients, $subject, $html);
        if (!$result['success']) {
            \error_log('Live session link email failed: ' . $result['error']);
            $this->admin->jsonError('The email could not be sent.');
        }

        $this->admin->jsonSuccess(['success' => true, 'email' => $customer['email']]);
    }

    private function database(): OsmiumPDO
    {
        $database = $this->osmium->dataSource;
        $isMissing = $database === null;
        if ($isMissing) {
            throw new \LogicException('Database is not available.');
        }

        return $database;
    }
}
