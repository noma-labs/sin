-- The Persone page of the photos counts the photos of each person: grouped by persona_id and persona_nome straight from this index
CREATE INDEX idx_photos_people_persona_nome ON photos_people(persona_id, persona_nome);
