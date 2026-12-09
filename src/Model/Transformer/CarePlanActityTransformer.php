<?php

namespace Gems\Api\Fhir\Model\Transformer;

use Gems\Api\Fhir\Endpoints;
use Gems\Db\ResultFetcher;
use Gems\Tracker\Token\LaminasTokenSelect;
use Zalt\Model\MetaModelInterface;
use Zalt\Model\Transform\ModelTransformerAbstract;

class CarePlanActityTransformer extends ModelTransformerAbstract
{

    public function __construct(
        protected readonly ResultFetcher $resultFetcher,
    )
    {
    }

    /**
     * @param MetaModelInterface $model
     * @param array<mixed> $data
     * @param bool $new
     * @param bool $isPostData
     * @return array<mixed>
     */
    public function transformLoad(MetaModelInterface $model, array $data, $new = false, $isPostData = false): array
    {
        foreach ($data as $key => $row) {
            $respondentTrackId = $row['gr2t_id_respondent_track'];
            $tokens = $this->getTrackTokens($respondentTrackId);
            $tokenRows = [];
            foreach($tokens as $token) {
                $tokenRow = [
                    'reference' => [
                        'type' => 'Questionnaire-task',
                        'id' => $token['gto_id_token'],
                        'reference' => Endpoints::QUESTIONNAIRE_TASK . $token['gto_id_token'],
                    ],
                ];
                $tokenRows[] = $tokenRow;
            }
            if (count($tokenRows)) {
                $data[$key]['activity'] = $tokenRows;
            }
        }

        return $data;
    }

    /**
     * @param int $respondentTrackId
     * @return array<mixed>
     */
    protected function getTrackTokens(int $respondentTrackId): array
    {
        $tokenSelect = new LaminasTokenSelect($this->resultFetcher);
        $tokenSelect->andReceptionCodes([]);
        $tokenSelect->forRespondentTrack($respondentTrackId);
        $tokenSelect->onlySucces();

        return $tokenSelect->fetchAll();
    }
}
