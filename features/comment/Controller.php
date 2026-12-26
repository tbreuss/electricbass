<?php

namespace app\features\comment;

use app\components\AltchaChallengeAction;
use app\features\comment\models\Comment;
use app\helpers\Url;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\GoneHttpException;

final class Controller extends \yii\web\Controller
{
    /**
     * @phpstan-return array<string, array<string, mixed>>
     */
    public function actions(): array
    {
        return [
            'altcha-challenge' => [
                'class' => AltchaChallengeAction::class,
            ],
        ];
    }

    public function actionIndex(string $name, int $id): string
    {
        $request = Yii::$app->request;
        $queryParams = array_diff_key($request->getQueryParams(), ['id' => 0, 'name' => '']);
        $referrer = $request->getReferrer();
        $hostInfo = $request->getHostInfo();

        if (!empty($queryParams)) {
            throw new GoneHttpException();
        }

        if (is_string($referrer) && is_string($hostInfo) && !str_starts_with($referrer, $hostInfo)) {
            throw new GoneHttpException();
        }

        [$title, $url] = $this->fetchTitleAndUrlFromParentTable($name, $id);

        $model = new Comment();
        $model->tableName = $name;
        $model->tableId = $id;

        $count = Comment::find()
            ->where('active = 1 AND deleted = 0 AND tableName = :tableName AND tableId = :tableId', [':tableName' => $name, ':tableId' => $id])
            ->count();

        if ($request->isPost) {
            $session = Yii::$app->session;
            if (!$model->load($request->post())) {
                $error = 'Beim Laden der Formulardaten ist ein Fehler aufgetreten.';
                $session->setFlash('comment/error', $error);
            } elseif (!$model->validate()) {
                $error = 'Beim Validieren der Formulardaten ist ein Fehler aufgetreten.';
                $session->setFlash('comment/error', $error);
            } else {
                if (empty($model->nspm)) {
                    $model->email = '';
                    $model->website = '';
                    $model->ipAddress = $_SERVER['REMOTE_ADDR'];
                    $model->active = 1;
                    $model->save(false);

                    $this->updateCounterOnParentTable($name, $id);
                    $this->sendMailToAdmin($model);
                } else {
                    Yii::warning('Comments form - spam attack');
                }
                $success = 'Vielen Dank! Wir haben deinen Kommentar freigeschaltet.';
                $session->setFlash('comment/success', $success);
            }
        }

        return $this->render('@app/features/comment/views/index', [
            'model' => $model,
            'count' => $count,
            'url' => $url,
            'title' => $title,
        ]);
    }

    public function actionRules(): string
    {
        return $this->render('@app/features/comment/views/rules');
    }

    protected function sendMailToAdmin(Comment $model): bool
    {
        $textBody = $model->text;
        $textBody .= "\n\nName: $model->name";
        $textBody .= "\nE-Mail: $model->email";
        if (!empty($model->website)) {
            $textBody .= "\nWebsite: $model->website";
        }
        $textBody .= "\nIP-Adresse: " . $_SERVER['REMOTE_ADDR'];
        return Yii::$app->mailer->compose()
            ->setTo(Yii::$app->params['adminEmail'])
            ->setFrom(Yii::$app->params['senderEmail'])
            ->setSubject('Neuer Kommentar | electricbass.ch')
            ->setTextBody($textBody)
            ->send();
    }

    /**
     * @param string $table
     * @param int $id
     * @return int
     * @throws \yii\db\Exception
     */
    protected function updateCounterOnParentTable(string $table, int $id): int
    {
        $sql = 'INSERT INTO content_stat (content_type, content_id, comment_count, updated_at)
                VALUES (:t, :id, 1, NOW())
                ON DUPLICATE KEY UPDATE comment_count = comment_count + 1, updated_at = NOW()';
        return Yii::$app->db->createCommand($sql)
            ->bindValues([':t' => $table, ':id' => $id])
            ->execute();
    }

    private function fetchTitleAndUrlFromParentTable(string $table, int $id): array
    {
        if (!in_array($table, ['advertisement', 'album', 'blog', 'catalog', 'fingering', 'glossar', 'joke', 'lesson', 'quote', 'video', 'website'])) {
            throw new BadRequestHttpException();
        }

        if ($id < 1) {
            return match ($table) {
                'joke' => ['Bassistenwitze', Url::to(['/joke/index'])],
                'quote' => ['Zitate von Bassisten', Url::to(['/quote/index'])],
                default => throw new BadRequestHttpException(),
            };
        }

        $sql = sprintf('SELECT url, title FROM {{%s}} WHERE id=:id', $table);
        $row = Yii::$app->db->createCommand($sql, ['id' => $id])->queryOne();

        if (is_array($row)) {
            return [$row['title'], $row['url']];
        }

        throw new GoneHttpException();
    }
}
