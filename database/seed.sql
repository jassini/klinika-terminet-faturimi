-- Të dhëna fillestare për provë
USE klinika;

-- Përdoruesi: recepsioni / klinika123
INSERT INTO perdorues (emri_perdoruesit, fjalekalimi_hash, roli) VALUES
('recepsioni', '$2y$10$r.FjOZG.HEVz9n0ICLAbkeeAP7/dh6ICazDiW/XBMLolrpKFf/GR.', 'recepsionist');

INSERT INTO pacient (emri, mbiemri, telefoni, email, numri_personal, data_lindjes, ka_sigurim) VALUES
('Arta', 'Krasniqi', '044111222', 'arta@example.com', '1234567890', '1990-04-12', 1),
('Blerim', 'Gashi', '045333444', 'blerim@example.com', '2345678901', '1985-09-30', 0),
('Dona', 'Berisha', '049555666', '', '3456789012', '2001-01-20', 0);

INSERT INTO specializim (emri, pershkrimi) VALUES
('Mjekësi familjare', 'Kontrolle të përgjithshme'),
('Kardiologji', 'Sëmundjet e zemrës'),
('Dermatologji', 'Sëmundjet e lëkurës');

INSERT INTO mjek (emri, mbiemri, telefoni, email, numri_licences, data_punesimit, specializim_id) VALUES
('Ilir', 'Hoxha', '044700100', 'ilir@example.com', 'L-1001', '2018-03-01', 1),
('Vjosa', 'Shala', '044700200', 'vjosa@example.com', 'L-1002', '2020-06-15', 2),
('Faton', 'Morina', '044700300', 'faton@example.com', 'L-1003', '2022-01-10', 3);

-- Orari: e hënë deri të premten, paradite dhe pasdite
INSERT INTO orar_pune (mjek_id, dita, ora_fillimit, ora_mbarimit)
SELECT m.id, d.dita, o.fillimi, o.mbarimi
FROM mjek m
CROSS JOIN (SELECT 1 AS dita UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) d
CROSS JOIN (SELECT '08:00:00' AS fillimi, '12:00:00' AS mbarimi UNION SELECT '13:00:00', '16:00:00') o;

INSERT INTO sherbim (specializim_id, emri, cmimi_baze, kohezgjatja, eshte_baze) VALUES
(1, 'Kontroll i përgjithshëm', 15.00, 30, 1),
(1, 'Analiza e gjakut', 12.00, 15, 0),
(1, 'Matja e tensionit', 3.00, 10, 0),
(2, 'Kontroll kardiologjik', 30.00, 30, 1),
(2, 'EKG', 20.00, 20, 0),
(2, 'Ultrazë e zemrës', 45.00, 30, 0),
(3, 'Kontroll dermatologjik', 25.00, 30, 1),
(3, 'Heqje e nishanit', 60.00, 45, 0);
