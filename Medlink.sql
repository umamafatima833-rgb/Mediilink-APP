create schema Medlink;
use Medlink;
create table Patient(
PID int primary key not null,
PName varchar(30),
CNIC varchar(15) unique,
FName varchar(50),
Contact varchar(20),
City varchar(20),
Address varchar(100),
Age int not null,
Gender varchar(10)
);
create table Hospital(
HID int primary key not null,
HName varchar(30),
City varchar(20),
Address varchar(30),
Contact varchar(20),
Email varchar(40)
);
create table Doctor(
DID int primary key not null,
DName varchar(20),
Speciality varchar(30),
Contact varchar(15),
Gender varchar(10),
City varchar(20),
HID int not null,
foreign key(HID) references Hospital(HID)
);
create table Visit(
VID int primary key not null,
Visitdate date,
Complaint varchar(100),
Complaint_Duration varchar(50),
Diagnosis varchar(30),
Treatment varchar(40),
PID int not null,
HID int not null,
DID int not null,
foreign key(PID) references Patient(PID),
foreign key(HID) references Hospital(HID),
foreign key(DID) references Doctor(DID)
);
create table Medicine(
MID int primary key not null,
MName varchar(20),
Generic_Name varchar(20),
Manufacturer varchar(30)
);
create table Prescription(
PersID int primary key not null,
Dose varchar(20),
Duration varchar(30),
Instruction varchar(50),
MID int not null,
VID int not null,
foreign key(MID) references Medicine(MID),
foreign key(VID) references Visit(VID)
);
create table Users(
UID int primary key not null,
UName varchar(20),
UserPassword varchar(200),
UserRole varchar(40)
);
insert into Patient
(PID, PName, CNIC, FName, Contact, City, Address, Age, Gender)
values (101, 'Ali Ahmed', '35202-1000001-1', 'Ahmed Ali', '03001234567', 'Sahiwal', 'College Road', 25, 'Male'),
(102, 'Sara Khan', '35202-1000002-1', 'Imran Khan', '03011234567', 'Lahore', 'Model Town', 22, 'Female'),
(103, 'Usman Tariq', '35202-1000003-1', 'Tariq Ahmed', '03021234567', 'Okara', 'GT Road', 30, 'Male'),
(104, 'Ayesha Malik', '35202-1000004-1', 'Aslam Malik', '03031234567', 'Sahiwal', 'Farid Town', 28, 'Female'),
(105, 'Hassan Raza', '35202-1000005-1', 'Raza Ahmed', '03041234567', 'Lahore', 'DHA', 35, 'Male'),
(106, 'Zainab Ali', '35202-1000006-1', 'Ali Hassan', '03051234567', 'Multan', 'Cantt Area', 24, 'Female'),
(107, 'Hamza Noor', '35202-1000007-1', 'Noor Ahmed', '03061234567', 'Okara', 'Depalpur Road', 40, 'Male'),
(108, 'Fatima Aslam', '35202-1000008-1', 'Aslam Shah', '03071234567', 'Sahiwal', 'Church Road', 31, 'Female'),
(109, 'Bilal Shah', '35202-1000009-1', 'Shah Ahmed', '03081234567', 'Lahore', 'Johar Town', 27, 'Male'),
(110, 'Hira Ahmed', '35202-1000010-1', 'Ahmed Raza', '03091234567', 'Multan', 'Bosan Road', 29, 'Female'),
(111, 'Danish Ali', '35202-1000011-1', 'Ali Raza', '03101234567', 'Lahore', 'Model Town', 32, 'Male');
insert into Hospital
(HID, HName, City, Address, Contact, Email)
values (301, 'City Hospital', 'Sahiwal', 'College Road', '0401111111', 'city@gmail.com'),
(302, 'General Hospital', 'Lahore', 'Mall Road', '0421111111', 'general@gmail.com'),
(303, 'Al Shifa Hospital', 'Okara', 'GT Road', '0441111111', 'shifa@gmail.com'),
(304, 'Care Hospital', 'Multan', 'Cantt Area', '0611111111', 'care@gmail.com'),
(305, 'National Hospital', 'Lahore', 'DHA', '0422222222', 'national@gmail.com'),
(306, 'Medicare Hospital', 'Sahiwal', 'Farid Town', '0402222222', 'medicare@gmail.com'),
(307, 'Iqbal Hospital', 'Okara', 'Depalpur Road', '0442222222', 'iqbal@gmail.com'),
(308, 'Life Care Hospital', 'Multan', 'Bosan Road', '0612222222', 'lifecare@gmail.com'),
(309, 'Family Hospital', 'Lahore', 'Johar Town', '0423333333', 'family@gmail.com'),
(310, 'Hope Hospital', 'Sahiwal', 'Church Road', '0403333333', 'hope@gmail.com'),
(311, 'Medlink Hospital', 'Lahore', 'Johar Town', '0424444444', 'medlink@gmail.com');
insert into Doctor
(DID, DName, Speciality, Contact, Gender, City, HID)
values (201, 'Ahmed Khan', 'Cardiologist', '03011111111', 'Male', 'Sahiwal', 301),
(202, 'Sara Malik', 'Dermatologist', '03022222222', 'Female', 'Lahore', 302),
(203, 'Usman Ali', 'Neurologist', '03033333333', 'Male', 'Okara', 303),
(204, 'Ayesha Noor', 'Pediatrician', '03044444444', 'Female', 'Multan', 304),
(205, 'Bilal Ahmed', 'Surgeon', '03055555555', 'Male', 'Lahore', 305),
(206, 'Hina Tariq', 'Gynecologist', '03066666666', 'Female', 'Sahiwal', 306),
(207, 'Hamza Raza', 'Dentist', '03077777777', 'Male', 'Okara', 307),
(208, 'Fatima Shah', 'ENT Specialist', '03088888888', 'Female', 'Multan', 308),
(209, 'Ali Hassan', 'Orthopedic', '03099999999', 'Male', 'Lahore', 309),
(210, 'Zainab Aslam', 'General Physician', '03100000000', 'Female', 'Sahiwal', 310),
(211, 'Danish Ahmed', 'Cardiologist', '03111111111', 'Male', 'Lahore', 311);
insert into Visit
(VID, Visitdate, Complaint, Complaint_Duration, Diagnosis, Treatment, PID, HID, DID)
values (401, '2026-12-01', 'Chest pain', '2 days', 'High BP', 'Medication', 101, 301, 201),
(402, '2026-12-02', 'Skin allergy', '3 days', 'Allergy', 'Medication', 102, 302, 202),
(403, '2026-12-03', 'Headache', '1 day', 'Migraine', 'Rest', 103, 303, 203),
(404, '2026-12-04', 'Fever', '2 days', 'Viral fever', 'Medication', 104, 304, 204),
(405, '2026-12-05', 'Back pain', '5 days', 'Muscle strain', 'Physiotherapy', 105, 305, 205),
(406, '2026-12-06', 'Stomach pain', '3 days', 'Gastritis', 'Medication', 106, 306, 206),
(407, '2026-12-07', 'Tooth pain', '4 days', 'Dental cavity', 'Dental care', 107, 307, 207),
(408, '2026-12-08', 'Ear pain', '2 days', 'Ear infection', 'Medication', 108, 308, 208),
(409, '2026-12-09', 'Joint pain', '1 week', 'Arthritis', 'Physiotherapy', 109, 309, 209),
(410, '2026-12-10', 'Cough', '3 days', 'Flu', 'Medication', 110, 310, 210),
(411, '2026-12-06', 'Headache', '2 days', 'Migraine', 'Follow-up', 111, 311, 211),
(412, '2026-12-06', 'Chest discomfort', '1 day', 'High BP', 'Follow-up', 111, 311, 211);
insert into Medicine
values (501, 'Panadol', 'Paracetamol', 'GSK'),
(502, 'Brufen', 'Ibuprofen', 'Abbott'),
(503, 'Augmentin', 'Amoxicillin', 'GSK'),
(504, 'Rigix', 'Cetirizine', 'AGP'),
(505, 'Disprin', 'Aspirin', 'Reckitt'),
(506, 'Flagyl', 'Metronidazole', 'Sanofi'),
(507, 'Nexum', 'Esomeprazole', 'Getz'),
(508, 'Calpol', 'Paracetamol', 'GSK'),
(509, 'Ponstan', 'Mefenamic Acid', 'Pfizer'),
(510, 'Klaricid', 'Clarithromycin', 'Abbott'),
(511, 'SampleMed', 'GenericMed', 'Sample Pharma');
insert into Prescription
(PersID, Dose, Duration, Instruction, MID, VID)
values (601, '500 mg', '3 days', 'After meal', 501, 401),
(602, '200 mg', '2 days', 'After meal', 502, 402),
(603, '625 mg', '5 days', 'As directed', 503, 403),
(604, '10 mg', '3 days', 'Once daily', 504, 404),
(605, '300 mg', '2 days', 'After meal', 505, 405),
(606, '400 mg', '5 days', 'As directed', 506, 406),
(607, '20 mg', '7 days', 'Before meal', 507, 407),
(608, '500 mg', '3 days', 'As directed', 508, 408),
(609, '250 mg', '3 days', 'After meal', 509, 409),
(610, '500 mg', '5 days', 'As directed', 510, 410),
(611, 'Sample dose', '2 days', 'As directed', 511, 411),
(612, 'Sample dose', '2 days', 'As directed', 511, 412);
insert into Users
(UID, UName, UserPassword, UserRole)
values (701, 'admin1', 'pass1', 'Admin'),
(702, 'doctor1', 'pass2', 'Doctor'),
(703, 'doctor2', 'pass3', 'Doctor'),
(704, 'doctor3', 'pass4', 'Doctor'),
(705, 'reception1', 'pass5', 'Receptionist'),
(706, 'reception2', 'pass6', 'Receptionist'),
(707, 'admin2', 'pass7', 'Admin'),
(708, 'doctor4', 'pass8', 'Doctor'),
(709, 'reception3', 'pass9', 'Receptionist'),
(710, 'doctor5', 'pass10', 'Doctor'),
(711, 'doctor6', 'pass11', 'Doctor');
show tables;
select *from Patient where PID=111;
select *from Visit where PID=111;
update Patient
set Contact='03211234567'
where PID=111;
select PName,Visitdate,Diagnosis from Patient
inner join Visit on Patient.PID=Visit.PID;
select PName, DName, HName, Diagnosis, Visitdate
from Patient
inner join Visit on Patient.PID=Visit.PID
inner join Doctor on Doctor.DID=Visit.DID
inner join Hospital on Hospital.HID=Visit.HID;
select PName,Diagnosis,MName,Dose,Duration
from Patient 
inner join Visit on Patient.PID=Visit.PID 
inner join Prescription on Visit.VID=Prescription.VID
inner join medicine on Prescription.MID=medicine.MID;
select count(*)from Patient;
select PID,count(*) from Visit group by PID;
select HID,COUNT(*)
from Doctor
group by HID;
select PID ,count(*) from Visit group by PID having count(*)>1;
select Patient.PID,PName from Patient
left join Visit on Patient.PID=Visit.PID;
select DID ,DName,Speciality from Doctor
where HID=311;
select HID,HName,City from Hospital
where City='Lahore'; 
update Patient set Address='Johar Town' where PID=111;
select PName,Visitdate,Complaint,Complaint_Duration,Diagnosis,Treatment,DName,HName
from Patient inner join Visit on Patient.PID=Visit.PID 
inner join Doctor on Doctor.DID=Visit.DID
inner join Hospital on Hospital.HID=Visit.HID
where Patient.PID=111;