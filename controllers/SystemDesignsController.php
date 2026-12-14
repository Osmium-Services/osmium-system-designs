<?php

declare(strict_types=1);

namespace Osmium\Services\SystemDesigns\Controllers;

use Osmium\Core\Library\MailerFactory;
use Osmium\Core\Library\OsmiumPDO;
use Osmium\Core\Library\ReplyToMailer;
use Osmium\Modules\Admin\Core\AdminController;
use Osmium\Services\SystemDesigns\Models\LiveSession;
use Osmium\Services\SystemDesigns\Models\SavedDesign;

/**
 * System designs admin: the designs customers have sent from the site's planner. Read only.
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
        if (!$live->isReady()) $this->admin->jsonError('This site has no live sessions table.');

        $action = $input['action'] ?? '';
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

    /** Emails the customer the link to watch their design. Answers JSON and stops. */
    private function emailCustomerLink(LiveSession $live, int $id): void
    {
        $customer = $live->customerLink($id);
        if ($customer === null || $customer['email'] === '') $this->admin->jsonError('This session has no customer email.');

        $config = $this->osmium->config;
        $siteName = (string) $config->site->name;
        $link = \rtrim((string) $config->site->FQDN, '/') . '/system-builder/?watch=' . $customer['viewerToken'];
        $h = fn (string $text): string => \htmlspecialchars($text, ENT_QUOTES);
        $subject = "Watch your {$siteName} system design live";
        $html = '<p>Hello ' . $h($customer['name']) . ',</p>'
            . "<p>Here is your private link to watch your system design on screen while we talk it through. You can only watch: we make the changes, and you will see them as we go.</p>"
            . '<p><a href="' . $h($link) . '"><strong>Watch your design live</strong></a></p>'
            . '<p>The link stops working after ' . LiveSession::HOURS . ' hours.</p>';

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
